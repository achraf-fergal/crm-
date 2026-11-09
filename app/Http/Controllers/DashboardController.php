<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Services\DashboardWidgetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly DashboardWidgetService $widgetService,
    ) {}

    /**
     * Affiche le tableau de bord opérationnel.
     */
    public function index(Request $request)
    {
        $widgets = $this->widgetService->getVisibleWidgets();

        $data = [
            'widgets' => $widgets,
            'hasConfiguredWidgets' => count($widgets) > 0,
            'kpis' => $this->dashboardService->getKpis(),
            'todayAppointments' => $this->dashboardService->getTodayAppointments(),
            'weekAppointments' => $this->dashboardService->getWeekAppointments(),
            'overdueTasks' => $this->dashboardService->getOverdueTasks(),
            'upcomingTasks' => $this->dashboardService->getUpcomingTasks(),
            'recentTransactions' => $this->dashboardService->getRecentTransactions(),
            'recentClients' => $this->dashboardService->getRecentClients(),
            'recentProperties' => $this->dashboardService->getRecentAvailableProperties(),
            'inquiryStats' => $this->dashboardService->getInquiryStats(),
            'recentInquiries' => $this->dashboardService->getRecentInquiries(),
            'isAdmin' => $this->dashboardService->isAdmin(Auth::user()),
        ];

        return view('dashboard', $data);
    }
}
