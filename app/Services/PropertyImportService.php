<?php

namespace App\Services;

use App\Models\PropertyAttribute;
use App\Support\AttributeHeadingNormalizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv as CsvReader;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

class PropertyImportService
{
    private const HEADER_ALIASES = [
        // Maquette workbook ID is intentionally matched against properties.reference by PropertyController::import.
        'reference' => ['reference', 'ref', 'reference bien', 'ref bien', 'reference du bien', 'code bien', 'id', 'id affiche'],
        'title' => ['titre', 'title', 'nom', 'nom bien', 'nom du bien', 'titre du bien'],
        'description' => ['description'],
        'project' => ['projet', 'project', 'nom projet', 'nom du projet', 'projet immobilier'],
        'phase' => ['tranche', 'phase', 'nom tranche', 'nom de la tranche', 'phase du projet'],
        'type' => ['type', 'type de bien', 'type bien', 'categorie', 'categorie du bien'],
        'status' => ['statut', 'status', 'etat', 'etat du bien'],
        'surface' => ['surface', 'superficie', 'surface m2', 'surface m 2', 'superficie m2', 'superficie m 2'],
        'price' => ['prix', 'price', 'prix de vente', 'prix mad', 'prix dh', 'montant'],
        'building' => ['immeble', 'immeuble', 'building', 'batiment', 'batiment immeuble'],
        'apartment_number' => ['app', 'appartement', 'numero appartement', 'numero app', 'apartment', 'apartment number', 'bien'],
        'floor' => ['etage', 'floor', 'niv', 'niveau'],
        'surface_habitable' => ['sur app', 'surface app', 'surface habitable', 'sur_app'],
        'surface_terrasse' => ['sur ter', 'surface ter', 'surface terrasse', 'sur_ter', 'terrace', 'terrasse'],
        'surface_cadastrale' => ['sur cad', 'surface cad', 'surface cadastrale', 'sur_cad'],
        't360' => ['t360'],
        'id_gesimo' => ['id gesimo', 'id_gesimo', 'gesimo'],
        'has_2d' => ['d2', '2d', 'c2d', 'has 2d'],
        'has_3d' => ['d3', '3d', 'c3d', 'has 3d'],
    ];

    private const REQUIRED_HEADERS = [
        'reference',
        'title',
        'project',
        'phase',
        'type',
        'surface',
        'price',
    ];

    /**
     * Parse a CSV/XLS/XLSX file and preserve the source worksheet row number.
     *
     * @return array{records: array<int, array<string, mixed>>, errors: array<int, string>, schema?: string}
     */
    public function read(UploadedFile $file): array
    {
        try {
            $path = $file->getRealPath();
            if (! $path || ! is_file($path)) {
                return $this->failure('Le fichier importé est introuvable.');
            }

            $reader = IOFactory::createReaderForFile($path);
            if ($reader instanceof CsvReader) {
                $reader->setDelimiter($this->detectCsvDelimiter($path));
                $reader->setEnclosure('"');
                $reader->setInputEncoding('UTF-8');
            }
            $reader->setReadDataOnly(false);

            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $this->readNonEmptyCells($sheet);

            if ($rows === []) {
                return $this->failure('Le fichier ne contient aucune donnée.');
            }

            $candidateRows = [];
            foreach (array_keys($rows) as $rowNumber) {
                $candidateRows[] = (int) $rowNumber;
                if (count($candidateRows) >= 10) {
                    break;
                }
            }

            $headerRow = null;
            $headerColumns = [];
            $unknownColumns = [];
            $blockedColumns = [];
            $ambiguousColumns = [];
            $unresolvedFeatureColumns = [];
            $sourceHeaders = [];
            $bestScore = 0;
            $attributeValueService = app(PropertyAttributeValueService::class);
            $blockedResolutions = [];
            foreach ($candidateRows as $rowNumber) {
                $mapped = [];
                $unknown = [];
                $blocked = [];
                $ambiguous = [];
                $unresolvedFeature = [];
                $sources = [];
                $rowBlockedResolutions = [];
                foreach ($rows[$rowNumber] as $columnIndex => $cell) {
                    $label = $this->cellText($cell, true);
                    if ($label === '') {
                        continue;
                    }
                    $canonical = $this->canonicalHeader($label);

                    if ($canonical === null) {
                        $featureKey = null;

                        // Resolve exported stable references using their actual key.
                        if (preg_match('/^feature\.([a-z0-9_]+)$/i', trim($label), $matches) === 1) {
                            $featureKey = strtolower($matches[1]);
                        }

                        $lookupHeading = $featureKey ?? $label;
                        $resolution = $attributeValueService->resolveStatusAware($lookupHeading);
                        $attribute = $resolution['attribute'];

                        switch ($resolution['status']) {
                            case PropertyAttributeValueService::RESOLVED:
                                if (! $attribute instanceof PropertyAttribute) {
                                    throw new \LogicException('Resolved EAV attribute is missing.');
                                }
                                $canonical = $attribute->column_key;
                                break;

                            case PropertyAttributeValueService::BLOCKED:
                                if (! $attribute instanceof PropertyAttribute) {
                                    throw new \LogicException('Blocked EAV attribute is missing.');
                                }
                                $blockedKey = '_blocked_'.$columnIndex;
                                $blocked[$blockedKey] = $columnIndex;
                                $sources[$blockedKey] = $label;
                                // Controller expects the actual Eloquent model.
                                $rowBlockedResolutions[$columnIndex] = $attribute;
                                break;

                            case PropertyAttributeValueService::AMBIGUOUS:
                                $ambiguousKey = '_ambiguous_'.$columnIndex;
                                $ambiguous[$ambiguousKey] = $columnIndex;
                                $sources[$ambiguousKey] = $label;
                                break;

                            case PropertyAttributeValueService::NOT_FOUND:
                                if ($featureKey !== null) {
                                    // An unknown stable reference is an error, not a free heading eligible for registration.
                                    $featureKeyName = '_unresolved_feature_'.$columnIndex;
                                    $unresolvedFeature[$featureKeyName] = $columnIndex;
                                    $sources[$featureKeyName] = $label;
                                } else {
                                    $unknownKey = '_unknown_'.$columnIndex;
                                    $unknown[$unknownKey] = $columnIndex;
                                    $sources[$unknownKey] = $label;
                                }
                                break;

                            default:
                                throw new \LogicException('Unexpected attribute resolution status.');
                        }
                    }

                    if ($canonical !== null) {
                        $mapped[$canonical][] = $columnIndex;
                        $sources[$canonical] = $label;
                    }
                }

                $score = array_sum(array_map('count', $mapped));
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $headerRow = $rowNumber;
                    $headerColumns = $mapped;
                    $unknownColumns = $unknown;
                    $blockedColumns = $blocked;
                    $sourceHeaders = $sources;
                    $blockedResolutions = $rowBlockedResolutions;
                    $ambiguousColumns = $ambiguous;
                    $unresolvedFeatureColumns = $unresolvedFeature;
                }
            }

            if ($headerRow === null) {
                return $this->failure('En-têtes introuvables dans les 10 premières lignes non vides.');
            }

            $errors = [];
            $normalizedHeadings = [];
            foreach ($rows[$headerRow] as $columnIndex => $cell) {
                $label = $this->cellText($cell, true);
                if ($label === '') {
                    continue;
                }
                $normalized = $this->normalizeMatch($label);
                if (isset($normalizedHeadings[$normalized])) {
                    $errors[] = "En-têtes dupliqués après normalisation : « {$normalizedHeadings[$normalized]} » et « {$label} ».";
                } else {
                    $normalizedHeadings[$normalized] = $label;
                }
            }
            foreach ($headerColumns as $header => $columns) {
                if (count($columns) > 1) {
                    $errors[] = "En-tête dupliqué : plusieurs colonnes correspondent à « {$header} ».";
                }
            }

            $isMaquetteSheet = isset($headerColumns['building'], $headerColumns['apartment_number'])
                && (isset($headerColumns['surface_habitable']) || isset($headerColumns['surface']));
            $requiredHeaders = $isMaquetteSheet
                ? ['reference', 'type']
                : self::REQUIRED_HEADERS;

            // Blocked columns cannot be silently dropped in Maquette imports
            $blockedHeaders = [];
            foreach (array_intersect_key($sourceHeaders, $blockedColumns) as $blockedKey => $heading) {
                $columnIndex = $blockedColumns[$blockedKey];
                $blockedHeaders[$heading] = $blockedResolutions[$columnIndex] ?? null;
            }
            if ($isMaquetteSheet && $blockedHeaders !== []) {
                $blockedHeadingList = implode(', ', array_keys($blockedHeaders));

                return $this->failure('En-têtes bloqués non autorisés dans le fichier Maquette : '.$blockedHeadingList.'. Ces colonnes doivent être rejetées ou approuvées avant l\'import.');
            }
            if ($isMaquetteSheet && $unknownColumns !== []) {
                $unknownHeadingList = implode(', ', array_intersect_key($sourceHeaders, $unknownColumns));

                return $this->failure('En-têtes inconnus non autorisés dans le fichier Maquette : '.$unknownHeadingList.'.');
            }
            foreach ($ambiguousColumns as $ambiguousKey => $columnIndex) {
                $heading = $sourceHeaders[$ambiguousKey] ?? $ambiguousKey;
                $errors[] = "En-tête ambigu : « {$heading} » correspond à plusieurs définitions d'attributs.";
            }
            foreach ($unresolvedFeatureColumns as $featureKeyName => $columnIndex) {
                $heading = $sourceHeaders[$featureKeyName] ?? $featureKeyName;
                $errors[] = "Clé d'attribut stable introuvable : « {$heading} ».";
            }
            $missing = array_values(array_diff($requiredHeaders, array_keys($headerColumns)));
            if ($missing !== []) {
                $errors[] = 'Colonnes obligatoires manquantes : '.implode(', ', $missing).'.';
            }

            if ($errors !== []) {
                return ['records' => [], 'errors' => $errors];
            }

            $columns = [];
            foreach ($headerColumns as $header => $indexes) {
                $columns[$header] = $indexes[0];
            }
            foreach ($unknownColumns as $key => $columnIndex) {
                $columns[$key] = $columnIndex;
            }

            $records = [];
            foreach ($rows as $rowNumber => $cells) {
                if ((int) $rowNumber <= $headerRow) {
                    continue;
                }

                $record = ['_row_number' => (int) $rowNumber];
                $cellErrors = [];
                foreach ($columns as $header => $columnIndex) {
                    $cell = $cells[$columnIndex] ?? null;
                    try {
                        $record[$header] = str_starts_with($header, '_unknown_')
                        ? $this->dynamicCellValue($cell)
                        : $this->cellValue($cell, $header);
                    } catch (\UnexpectedValueException $exception) {
                        $sourceLabel = $sourceHeaders[$header] ?? $header;
                        $cellErrors[] = "Ligne Excel {$rowNumber}, colonne « {$sourceLabel} » : {$exception->getMessage()}";
                        $record[$header] = null;
                    }
                }
                $record['_cell_errors'] = $cellErrors;

                $hasImportableValue = false;
                foreach ($record as $key => $value) {
                    if ($key !== '_row_number' && $value !== null && $value !== '') {
                        $hasImportableValue = true;
                        break;
                    }
                }

                if ($hasImportableValue) {
                    $records[] = $record;
                }
            }

            if ($records === []) {
                return $this->failure('Aucune ligne de bien n’a été trouvée après les en-têtes.');
            }

            $unknownHeaders = array_intersect_key($sourceHeaders, $unknownColumns);
            $blockedHeaders = [];
            foreach (array_intersect_key($sourceHeaders, $blockedColumns) as $blockedKey => $heading) {
                $columnIndex = $blockedColumns[$blockedKey];
                $blockedHeaders[$heading] = $blockedResolutions[$columnIndex] ?? null;
            }

            return [
                'records' => $records,
                'errors' => [],
                'schema' => $isMaquetteSheet ? 'maquette' : 'standard',
                'header_row' => $headerRow,
                'source_headers' => $sourceHeaders,
                'unknown_headers' => $unknownHeaders,
                'blocked_headers' => $blockedHeaders,
            ];
        } catch (Throwable $exception) {
            Log::warning('Unable to read property import workbook.', [
                'exception_class' => $exception::class,
            ]);

            return $this->failure('Le fichier est invalide ou illisible. Vérifiez son format et réessayez.');
        }
    }

    private function dynamicCellValue(?array $cell): ?string
    {
        if ($cell === null) {
            return null;
        }

        $value = $cell['calculated'];

        if ($value instanceof RichText) {
            $value = $value->getPlainText();
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (! is_scalar($value)) {
            return null;
        }

        return $this->normalizeText($value);
    }

    public function normalizeText(mixed $value): ?string
    {
        if ($value === null || is_array($value) || is_object($value)) {
            return null;
        }

        $text = (string) $value;
        $text = preg_replace('/^[\s\p{Z}\x{FEFF}]+|[\s\p{Z}\x{FEFF}]+$/u', '', $text) ?? trim($text);

        return $text === '' ? null : $text;
    }

    public function normalizeMatch(mixed $value): string
    {
        return AttributeHeadingNormalizer::normalize($this->normalizeText($value) ?? '');
    }

    public function normalizeNumber(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) ? (float) $value : null;
        }

        $text = $this->normalizeText($value);
        if ($text === null) {
            return null;
        }

        $text = preg_replace('/[\s\p{Z}]+/u', '', $text) ?? $text;
        if (! preg_match('/^[+-]?[0-9.,]+$/', $text)) {
            return null;
        }

        $comma = strrpos($text, ',');
        $dot = strrpos($text, '.');

        if ($comma !== false && $dot !== false) {
            $decimalSeparator = $comma > $dot ? ',' : '.';
            $thousandsSeparator = $decimalSeparator === ',' ? '.' : ',';
            $text = str_replace($thousandsSeparator, '', $text);
            $text = str_replace($decimalSeparator, '.', $text);
        } elseif ($comma !== false) {
            if (substr_count($text, ',') > 1) {
                $lastComma = strrpos($text, ',');
                $fractionLength = strlen($text) - $lastComma - 1;
                $text = $fractionLength > 0 && $fractionLength <= 2
                    ? str_replace(',', '', substr($text, 0, $lastComma)).'.'.substr($text, $lastComma + 1)
                    : str_replace(',', '', $text);
            } else {
                $text = str_replace(',', '.', $text);
            }
        } elseif (substr_count($text, '.') > 1) {
            $parts = explode('.', $text);
            $lastPart = array_pop($parts);
            $text = count($parts) > 0 && strlen($lastPart) <= 2
                ? implode('', $parts).'.'.$lastPart
                : implode('', $parts).$lastPart;
        }

        return is_numeric($text) ? (float) $text : null;
    }

    /** @return array<int, array<int, array{raw: mixed, calculated: mixed, formatted: string, type: string}>> */
    private function readNonEmptyCells(Worksheet $sheet): array
    {
        $rows = [];
        foreach ($sheet->getCellCollection()->getCoordinates() as $coordinate) {
            $cell = $sheet->getCell($coordinate);
            $raw = $cell->getValue();
            $calculated = $cell->getDataType() === DataType::TYPE_FORMULA
                ? $cell->getCalculatedValue()
                : $raw;
            $formatted = $cell->getFormattedValue();

            $isBooleanCell = $cell->getDataType() === DataType::TYPE_BOOL && is_bool($raw);
            if (! $isBooleanCell && $this->normalizeText($raw) === null && $this->normalizeText($formatted) === null) {
                continue;
            }

            [$column, $rowNumber] = Coordinate::coordinateFromString($coordinate);
            $rows[(int) $rowNumber][Coordinate::columnIndexFromString($column)] = [
                'raw' => $raw,
                'calculated' => $calculated,
                'formatted' => (string) $formatted,
                'type' => $cell->getDataType(),
            ];
        }

        ksort($rows, SORT_NUMERIC);
        foreach ($rows as &$cells) {
            ksort($cells, SORT_NUMERIC);
        }
        unset($cells);

        return $rows;
    }

    private function canonicalHeader(string $header): ?string
    {
        $normalized = $this->normalizeMatch($header);

        foreach (self::HEADER_ALIASES as $canonical => $aliases) {
            foreach ($aliases as $alias) {
                if ($normalized === $this->normalizeMatch($alias)) {
                    return $canonical;
                }
            }
        }

        return null;
    }

    private function cellValue(?array $cell, string $header): mixed
    {
        if ($cell === null) {
            return null;
        }

        if ($header === 'reference') {
            return $this->normalizeText($cell['formatted']);
        }

        $value = $cell['calculated'];

        if ($value instanceof RichText) {
            $value = $value->getPlainText();
        }

        if (is_bool($value)) {
            return $value;
        }

        if (in_array($header, ['surface', 'price', 'surface_habitable', 'surface_terrasse', 'surface_cadastrale', 'floor'], true)) {
            return $this->normalizeNumber($value);
        }

        if (in_array($header, ['has_2d', 'has_3d'], true)) {
            $flag = Str::lower($this->normalizeText($value) ?? '');
            if ($flag === '') {
                return null;
            }
            if (in_array($flag, ['1', 'oui', 'yes', 'true', 'x', 'y', 'o'], true)) {
                return true;
            }
            if (in_array($flag, ['0', 'non', 'no', 'false', 'n', 'faux'], true)) {
                return false;
            }
            throw new \UnexpectedValueException('valeur booléenne attendue (oui/non, 1/0, true/false).');
        }

        return $this->normalizeText($value);
    }

    private function cellText(?array $cell, bool $formatted): string
    {
        if ($cell === null) {
            return '';
        }

        $value = $formatted ? $cell['formatted'] : $cell['raw'];
        if ($value instanceof RichText) {
            $value = $value->getPlainText();
        }

        return $this->normalizeText($value) ?? '';
    }

    private function detectCsvDelimiter(string $path): string
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return ';';
        }

        try {
            $line = '';
            while (($candidate = fgets($handle)) !== false) {
                if (trim($candidate) !== '') {
                    $line = $candidate;
                    break;
                }
            }
        } finally {
            fclose($handle);
        }

        $counts = [
            ';' => substr_count($line, ';'),
            ',' => substr_count($line, ','),
            "\t" => substr_count($line, "\t"),
        ];
        arsort($counts);

        return (string) array_key_first($counts);
    }

    /** @return array{records: array<int, array<string, mixed>>, errors: array<int, string>} */
    private function failure(string $message): array
    {
        return ['records' => [], 'errors' => [$message]];
    }
}
