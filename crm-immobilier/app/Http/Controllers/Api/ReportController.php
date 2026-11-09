<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    /**
     * Retourne les données du tableau de bord reporting en JSON.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $user = Auth::user();

        if (! $user->hasPermissionTo('reporting.view', 'web')) {
            abort(403, 'Accès refusé.');
        }

        $filters = $this->getFilters($request, $user);

        return response()->json([
            'filters' => $filters,
            'kpis' => $this->reportService->getKpis($filters, $user),
            'trends' => $this->reportService->getTrends($user),
            'charts' => [
                'sales_by_month' => $this->reportService->getSalesByMonth($filters, $user),
                'clients_by_month' => $this->reportService->getClientsByMonth($filters, $user),
                'properties_by_type' => $this->reportService->getPropertiesByType($filters, $user),
                'transactions_by_status' => $this->reportService->getTransactionsByStatus($filters, $user),
                'sales_by_commercial' => $this->reportService->getSalesByCommercial($filters, $user),
            ],
            'tables' => [
                'top_commercials' => $this->reportService->getTopCommercials($filters, $user)->values(),
                'property_stats' => $this->reportService->getPropertyStats($filters, $user)->values(),
                'transaction_stats' => $this->reportService->getTransactionStats($filters, $user)->values(),
            ],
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
}
