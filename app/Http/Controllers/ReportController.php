<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ExcelReportExport;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    /**
     * Affiche le tableau de bord de reporting.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $filters = $this->getFilters($request, $user);

        $commercials = $this->reportService->isAdmin($user)
            ? User::role('Commercial')->select('id', 'name')->orderBy('name')->get()
            : collect();

        $data = [
            'filters' => $filters,
            'commercials' => $commercials,
            'kpis' => $this->reportService->getKpis($filters, $user),
            'trends' => $this->reportService->getTrends($user),
            'salesByMonth' => $this->reportService->getSalesByMonth($filters, $user),
            'clientsByMonth' => $this->reportService->getClientsByMonth($filters, $user),
            'propertiesByType' => $this->reportService->getPropertiesByType($filters, $user),
            'transactionsByStatus' => $this->reportService->getTransactionsByStatus($filters, $user),
            'salesByCommercial' => $this->reportService->getSalesByCommercial($filters, $user),
            'topCommercials' => $this->reportService->getTopCommercials($filters, $user),
            'propertyStats' => $this->reportService->getPropertyStats($filters, $user),
            'transactionStats' => $this->reportService->getTransactionStats($filters, $user),
        ];

        return view('reports.index', $data);
    }

    /**
     * Export PDF du rapport.
     */
    public function exportPdf(Request $request)
    {
        $user = Auth::user();
        $filters = $this->getFilters($request, $user);
        $data = $this->buildExportData($filters, $user);

        $pdf = Pdf::loadView('reports.pdf', $data);
        $filename = 'rapport-'.now()->format('Y-m-d-His').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Export Excel (.xlsx) du rapport.
     */
    public function exportExcel(Request $request)
    {
        $user = Auth::user();
        $filters = $this->getFilters($request, $user);
        $data = $this->buildExportData($filters, $user);

        $excel = new ExcelReportExport;
        $content = $excel->generate($data, $filters);

        $filename = 'rapport-'.now()->format('Y-m-d-His').'.xlsx';

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Récupère et normalise les filtres de la requête.
     */
    protected function getFilters(Request $request, User $user): array
    {
        $filters = [
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ];

        if ($this->reportService->isAdmin($user)) {
            $filters['commercial_id'] = $request->input('commercial_id');
        } else {
            $filters['commercial_id'] = null;
        }

        // Période rapide : surcharge les dates si aucune date personnalisée n'est fournie.
        if (empty($filters['date_from']) && empty($filters['date_to'])) {
            match ($request->input('period')) {
                'this_month' => $this->setDateRange($filters, now()->startOfMonth(), now()->endOfMonth()),
                'this_quarter' => $this->setDateRange($filters, now()->startOfQuarter(), now()->endOfQuarter()),
                'this_year' => $this->setDateRange($filters, now()->startOfYear(), now()->endOfYear()),
                'all' => $this->setDateRange($filters, null, null),
                default => null,
            };
        }

        return $filters;
    }

    /**
     * Applique une plage de dates rapide.
     */
    protected function setDateRange(array &$filters, ?Carbon $from, ?Carbon $to): void
    {
        $filters['date_from'] = $from ? $from->format('Y-m-d') : null;
        $filters['date_to'] = $to ? $to->format('Y-m-d') : null;
    }

    /**
     * Rassemble les données pour les exports.
     */
    protected function buildExportData(array $filters, User $user): array
    {
        return [
            'filters' => $filters,
            'kpis' => $this->reportService->getKpis($filters, $user),
            'salesByMonth' => $this->reportService->getSalesByMonth($filters, $user),
            'clientsByMonth' => $this->reportService->getClientsByMonth($filters, $user),
            'propertiesByType' => $this->reportService->getPropertiesByType($filters, $user),
            'transactionsByStatus' => $this->reportService->getTransactionsByStatus($filters, $user),
            'salesByCommercial' => $this->reportService->getSalesByCommercial($filters, $user),
            'topCommercials' => $this->reportService->getTopCommercials($filters, $user),
            'propertyStats' => $this->reportService->getPropertyStats($filters, $user),
            'transactionStats' => $this->reportService->getTransactionStats($filters, $user),
        ];
    }
}
