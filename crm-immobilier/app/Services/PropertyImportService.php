<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Reader\Csv as CsvReader;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class PropertyImportService
{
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
     * @return array{records: array<int, array<string, mixed>>, errors: array<int, string>}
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
            $bestScore = 0;
            foreach ($candidateRows as $rowNumber) {
                $mapped = [];
                foreach ($rows[$rowNumber] as $columnIndex => $cell) {
                    $canonical = $this->canonicalHeader($this->cellText($cell, true));
                    if ($canonical !== null) {
                        $mapped[$canonical][] = $columnIndex;
                    }
                }

                $score = array_sum(array_map('count', $mapped));
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $headerRow = $rowNumber;
                    $headerColumns = $mapped;
                }
            }

            if ($headerRow === null) {
                return $this->failure('En-têtes introuvables dans les 10 premières lignes non vides.');
            }

            $errors = [];
            foreach ($headerColumns as $header => $columns) {
                if (count($columns) > 1) {
                    $errors[] = "En-tête dupliqué : plusieurs colonnes correspondent à « {$header} ».";
                }
            }

            $missing = array_values(array_diff(self::REQUIRED_HEADERS, array_keys($headerColumns)));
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

            $records = [];
            foreach ($rows as $rowNumber => $cells) {
                if ((int) $rowNumber <= $headerRow) {
                    continue;
                }

                $record = ['_row_number' => (int) $rowNumber];
                foreach ($columns as $header => $columnIndex) {
                    $cell = $cells[$columnIndex] ?? null;
                    $record[$header] = $this->cellValue($cell, $header);
                }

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

            return ['records' => $records, 'errors' => []];
        } catch (Throwable $exception) {
            Log::warning('Unable to read property import workbook.', [
                'exception_class' => $exception::class,
            ]);

            return $this->failure('Le fichier est invalide ou illisible. Vérifiez son format et réessayez.');
        }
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
        $text = $this->normalizeText($value) ?? '';
        $text = Str::lower(Str::ascii($text));
        $text = preg_replace('/[^a-z0-9]+/u', ' ', $text) ?? $text;

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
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
    private function readNonEmptyCells(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): array
    {
        $rows = [];
        foreach ($sheet->getCellCollection()->getCoordinates() as $coordinate) {
            $cell = $sheet->getCell($coordinate);
            $raw = $cell->getValue();
            $calculated = $cell->getDataType() === DataType::TYPE_FORMULA
                ? $cell->getCalculatedValue()
                : $raw;
            $formatted = $cell->getFormattedValue();

            if ($this->normalizeText($raw) === null && $this->normalizeText($formatted) === null) {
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

        return match ($normalized) {
            'reference', 'ref' => 'reference',
            'maquette reference', 'reference maquette', 'id apartment', 'id appartement' => 'maquette_reference',
            'maquette api public id', 'maquette connection public id', 'connexion maquette' => 'maquette_api_connection',
            'titre', 'title' => 'title',
            'description' => 'description',
            'projet', 'project' => 'project',
            'tranche', 'phase' => 'phase',
            'type', 'type de bien' => 'type',
            'statut', 'status' => 'status',
            'surface', 'superficie' => 'surface',
            'prix', 'price' => 'price',
            default => null,
        };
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

        if (in_array($header, ['surface', 'price'], true)) {
            return $this->normalizeNumber($value);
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
