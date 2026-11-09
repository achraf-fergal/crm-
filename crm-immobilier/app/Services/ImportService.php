<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv as CsvReader;

class ImportService
{
    /**
     * Lit un fichier CSV ou Excel et retourne un tableau de lignes associatives.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toArray(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'csv') {
            $reader = new CsvReader;
            $reader->setDelimiter(';');
            $reader->setEnclosure('"');
            $spreadsheet = $reader->load($file->getRealPath());
        } else {
            $spreadsheet = IOFactory::load($file->getRealPath());
        }

        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        if (empty($rows)) {
            return [];
        }

        $headers = array_map('strval', array_shift($rows));
        $headers = array_map('trim', $headers);

        $data = [];
        foreach ($rows as $row) {
            if (count(array_filter($row, fn ($value) => $value !== null && $value !== '')) === 0) {
                continue;
            }

            $data[] = array_combine(
                $headers,
                array_pad(array_map('strval', $row), count($headers), '')
            );
        }

        return $data;
    }
}
