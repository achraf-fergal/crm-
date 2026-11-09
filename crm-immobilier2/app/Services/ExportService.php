<?php

namespace App\Services;

use Illuminate\Support\Facades\Response as ResponseFacade;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportService
{
    /**
     * Exporte un tableau de données au format CSV.
     *
     * @param  array<int, array<string, mixed>>  $data
     * @param  array<int, string>  $headers
     */
    public function toCsv(array $data, array $headers, string $filename): BinaryFileResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($headers as $colIndex => $header) {
            $sheet->setCellValue([$colIndex + 1, 1], $header);
        }

        foreach ($data as $rowIndex => $row) {
            foreach (array_values($row) as $colIndex => $value) {
                $sheet->setCellValue([$colIndex + 1, $rowIndex + 2], $value);
            }
        }

        $writer = new Csv($spreadsheet);
        $writer->setDelimiter(';');
        $writer->setUseBOM(true);

        $tempPath = tempnam(sys_get_temp_dir(), 'export_');
        $writer->save($tempPath);

        return ResponseFacade::download($tempPath, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ])->deleteFileAfterSend();
    }

    /**
     * Exporte un tableau de données au format Excel.
     *
     * @param  array<int, array<string, mixed>>  $data
     * @param  array<int, string>  $headers
     */
    public function toExcel(array $data, array $headers, string $filename): BinaryFileResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($headers as $colIndex => $header) {
            $sheet->setCellValue([$colIndex + 1, 1], $header);
        }

        foreach ($data as $rowIndex => $row) {
            foreach (array_values($row) as $colIndex => $value) {
                $sheet->setCellValue([$colIndex + 1, $rowIndex + 2], $value);
            }
        }

        $writer = new Xlsx($spreadsheet);

        $tempPath = tempnam(sys_get_temp_dir(), 'export_');
        $writer->save($tempPath);

        return ResponseFacade::download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }
}
