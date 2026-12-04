<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelReportExport
{
    /**
     * Génère un fichier Excel (.xlsx) à partir des données du reporting.
     */
    public function generate(array $data, array $filters): string
    {
        $spreadsheet = new Spreadsheet;

        // Supprimer la feuille par défaut et recréer proprement
        $spreadsheet->removeSheetByIndex(0);

        $this->buildSummarySheet($spreadsheet, $data, $filters);
        $this->buildTopCommercialsSheet($spreadsheet, $data);
        $this->buildPropertyStatsSheet($spreadsheet, $data);
        $this->buildTransactionStatsSheet($spreadsheet, $data);
        $this->buildSalesByMonthSheet($spreadsheet, $data);
        $this->buildClientsByMonthSheet($spreadsheet, $data);
        $this->buildPropertiesByTypeSheet($spreadsheet, $data);
        $this->buildTransactionsByStatusSheet($spreadsheet, $data);
        $this->buildSalesByCommercialSheet($spreadsheet, $data);

        $writer = new Xlsx($spreadsheet);

        ob_start();
        $writer->save('php://output');

        return ob_get_clean();
    }

    /**
     * Crée une nouvelle feuille avec un titre.
     */
    protected function createSheet(Spreadsheet $spreadsheet, string $title): Worksheet
    {
        $sheet = new Worksheet($spreadsheet, $title);
        $spreadsheet->addSheet($sheet);

        return $sheet;
    }

    /**
     * Style d'en-tête de tableau.
     */
    protected function styleHeader(Worksheet $sheet, int $row, string $startColumn, string $endColumn): void
    {
        $sheet->getStyle($startColumn.$row.':'.$endColumn.$row)
            ->getFont()
            ->setBold(true);

        $sheet->getStyle($startColumn.$row.':'.$endColumn.$row)
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('DBEAFE');

        $sheet->getStyle($startColumn.$row.':'.$endColumn.$row)
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        $sheet->getStyle($startColumn.$row.':'.$endColumn.$row)
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    /**
     * Feuille récapitulative.
     */
    protected function buildSummarySheet(Spreadsheet $spreadsheet, array $data, array $filters): void
    {
        $sheet = $this->createSheet($spreadsheet, 'Résumé');
        $sheet->setCellValue('A1', 'Rapport CRM Immobilier');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->mergeCells('A1:C1');

        $sheet->setCellValue('A3', 'Généré le');
        $sheet->setCellValue('B3', now()->format('d/m/Y H:i'));

        $sheet->setCellValue('A4', 'Période');
        $period = ($filters['date_from'] ?? 'Début').' - '.($filters['date_to'] ?? 'Aujourd\'hui');
        $sheet->setCellValue('B4', $period);

        $sheet->setCellValue('A6', 'Indicateurs clés');
        $sheet->getStyle('A6')->getFont()->setBold(true)->setSize(13);

        $row = 7;
        $sheet->setCellValue('A'.$row, 'Indicateur');
        $sheet->setCellValue('B'.$row, 'Valeur');
        $this->styleHeader($sheet, $row, 'A', 'B');

        $labels = [
            'total_clients' => 'Clients',
            'total_prospects' => 'Prospects',
            'available_properties' => 'Biens disponibles',
            'reserved_properties' => 'Biens réservés',
            'sold_properties' => 'Biens vendus',
            'total_transactions' => 'Transactions',
            'total_sales' => 'Ventes',
            'revenue' => 'Chiffre d\'affaires',
            'total_appointments' => 'Rendez-vous',
            'conversion_rate' => 'Taux de conversion (%)',
        ];

        foreach ($labels as $key => $label) {
            $row++;
            $sheet->setCellValue('A'.$row, $label);
            $value = $data['kpis'][$key] ?? 0;
            $sheet->setCellValue('B'.$row, is_numeric($value) ? $value : $value);
        }

        $sheet->getStyle('B8:B'.$row)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getColumnDimension('A')->setWidth(35);
        $sheet->getColumnDimension('B')->setWidth(20);
    }

    /**
     * Feuille Top commerciaux.
     */
    protected function buildTopCommercialsSheet(Spreadsheet $spreadsheet, array $data): void
    {
        $sheet = $this->createSheet($spreadsheet, 'Top Commerciaux');

        $headers = ['Commercial', 'Transactions', 'Signées', 'Perdues', 'Ventes', 'CA'];
        $this->writeHeaders($sheet, $headers);

        $row = 2;
        foreach ($data['topCommercials'] as $item) {
            $sheet->setCellValue('A'.$row, $item->name);
            $sheet->setCellValue('B'.$row, $item->total_transactions);
            $sheet->setCellValue('C'.$row, $item->signed_transactions);
            $sheet->setCellValue('D'.$row, $item->lost_transactions);
            $sheet->setCellValue('E'.$row, $item->sales_count);
            $sheet->setCellValue('F'.$row, $item->revenue);
            $row++;
        }

        $sheet->getStyle('F2:F'.($row - 1))->getNumberFormat()->setFormatCode('#,##0.00');
        $this->autoSizeColumns($sheet, ['A', 'B', 'C', 'D', 'E', 'F']);
    }

    /**
     * Feuille Statistiques des biens.
     */
    protected function buildPropertyStatsSheet(Spreadsheet $spreadsheet, array $data): void
    {
        $sheet = $this->createSheet($spreadsheet, 'Stats Biens');

        $this->writeHeaders($sheet, ['Type de bien', 'Disponibles', 'Réservés', 'Vendus']);

        $row = 2;
        foreach ($data['propertyStats'] as $item) {
            if ($item->available > 0 || $item->reserved > 0 || $item->sold > 0) {
                $sheet->setCellValue('A'.$row, $item->type);
                $sheet->setCellValue('B'.$row, $item->available);
                $sheet->setCellValue('C'.$row, $item->reserved);
                $sheet->setCellValue('D'.$row, $item->sold);
                $row++;
            }
        }

        $this->autoSizeColumns($sheet, ['A', 'B', 'C', 'D']);
    }

    /**
     * Feuille Statistiques des transactions.
     */
    protected function buildTransactionStatsSheet(Spreadsheet $spreadsheet, array $data): void
    {
        $sheet = $this->createSheet($spreadsheet, 'Stats Transactions');

        $this->writeHeaders($sheet, ['Statut', 'Nombre', 'Montant total']);

        $row = 2;
        foreach ($data['transactionStats'] as $item) {
            $sheet->setCellValue('A'.$row, $item->status);
            $sheet->setCellValue('B'.$row, $item->count);
            $sheet->setCellValue('C'.$row, $item->total_amount);
            $row++;
        }

        $sheet->getStyle('C2:C'.($row - 1))->getNumberFormat()->setFormatCode('#,##0.00');
        $this->autoSizeColumns($sheet, ['A', 'B', 'C']);
    }

    /**
     * Feuille Ventes par mois.
     */
    protected function buildSalesByMonthSheet(Spreadsheet $spreadsheet, array $data): void
    {
        $sheet = $this->createSheet($spreadsheet, 'Ventes par mois');

        $this->writeHeaders($sheet, ['Mois', 'Nombre de ventes', 'CA']);

        $row = 2;
        foreach ($data['salesByMonth']['labels'] as $index => $label) {
            $sheet->setCellValue('A'.$row, $label);
            $sheet->setCellValue('B'.$row, $data['salesByMonth']['counts'][$index] ?? 0);
            $sheet->setCellValue('C'.$row, $data['salesByMonth']['amounts'][$index] ?? 0);
            $row++;
        }

        $sheet->getStyle('C2:C'.($row - 1))->getNumberFormat()->setFormatCode('#,##0.00');
        $this->autoSizeColumns($sheet, ['A', 'B', 'C']);
    }

    /**
     * Feuille Clients par mois.
     */
    protected function buildClientsByMonthSheet(Spreadsheet $spreadsheet, array $data): void
    {
        $sheet = $this->createSheet($spreadsheet, 'Clients par mois');

        $this->writeHeaders($sheet, ['Mois', 'Nouveaux clients']);

        $row = 2;
        foreach ($data['clientsByMonth']['labels'] as $index => $label) {
            $sheet->setCellValue('A'.$row, $label);
            $sheet->setCellValue('B'.$row, $data['clientsByMonth']['counts'][$index] ?? 0);
            $row++;
        }

        $this->autoSizeColumns($sheet, ['A', 'B']);
    }

    /**
     * Feuille Biens par type.
     */
    protected function buildPropertiesByTypeSheet(Spreadsheet $spreadsheet, array $data): void
    {
        $sheet = $this->createSheet($spreadsheet, 'Biens par type');

        $this->writeHeaders($sheet, ['Type de bien', 'Nombre']);

        $row = 2;
        foreach ($data['propertiesByType']['labels'] as $index => $label) {
            $sheet->setCellValue('A'.$row, $label);
            $sheet->setCellValue('B'.$row, $data['propertiesByType']['values'][$index] ?? 0);
            $row++;
        }

        $this->autoSizeColumns($sheet, ['A', 'B']);
    }

    /**
     * Feuille Transactions par statut.
     */
    protected function buildTransactionsByStatusSheet(Spreadsheet $spreadsheet, array $data): void
    {
        $sheet = $this->createSheet($spreadsheet, 'Transactions par statut');

        $this->writeHeaders($sheet, ['Statut', 'Nombre']);

        $row = 2;
        foreach ($data['transactionsByStatus']['labels'] as $index => $label) {
            $sheet->setCellValue('A'.$row, $label);
            $sheet->setCellValue('B'.$row, $data['transactionsByStatus']['values'][$index] ?? 0);
            $row++;
        }

        $this->autoSizeColumns($sheet, ['A', 'B']);
    }

    /**
     * Feuille Ventes par commercial.
     */
    protected function buildSalesByCommercialSheet(Spreadsheet $spreadsheet, array $data): void
    {
        $sheet = $this->createSheet($spreadsheet, 'Ventes par commercial');

        $this->writeHeaders($sheet, ['Commercial', 'Ventes', 'CA']);

        $row = 2;
        foreach ($data['salesByCommercial']['labels'] as $index => $label) {
            $sheet->setCellValue('A'.$row, $label);
            $sheet->setCellValue('B'.$row, $data['salesByCommercial']['sales'][$index] ?? 0);
            $sheet->setCellValue('C'.$row, $data['salesByCommercial']['revenue'][$index] ?? 0);
            $row++;
        }

        $sheet->getStyle('C2:C'.($row - 1))->getNumberFormat()->setFormatCode('#,##0.00');
        $this->autoSizeColumns($sheet, ['A', 'B', 'C']);
    }

    /**
     * Écrit les en-têtes d'une feuille.
     */
    protected function writeHeaders(Worksheet $sheet, array $headers): void
    {
        $column = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($column.'1', $header);
            $column++;
        }

        $lastColumn = chr(ord('A') + count($headers) - 1);
        $this->styleHeader($sheet, 1, 'A', $lastColumn);
    }

    /**
     * Ajuste automatiquement la largeur des colonnes.
     */
    protected function autoSizeColumns(Worksheet $sheet, array $columns): void
    {
        foreach ($columns as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
    }
}
