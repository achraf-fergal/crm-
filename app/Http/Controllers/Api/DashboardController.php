<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    /**
     * Retourne les données du tableau de bord en JSON.
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();

        return response()->json([
            'kpis' => $this->dashboardService->getKpis(),
            'today_appointments' => $this->dashboardService->getTodayAppointments(),
            'week_appointments' => $this->dashboardService->getWeekAppointments(),
            'overdue_tasks' => $this->dashboardService->getOverdueTasks(),
            'upcoming_tasks' => $this->dashboardService->getUpcomingTasks(),
            'recent_transactions' => $this->dashboardService->getRecentTransactions(),
            'recent_clients' => $this->dashboardService->getRecentClients(),
            'recent_properties' => $this->dashboardService->getRecentAvailableProperties(),
        ]);
    }
}
