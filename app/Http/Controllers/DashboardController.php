<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\User;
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
        /** @var User $user Authenticated by the dashboard route middleware. */
        $user = Auth::user();

        // Preserve the existing dashboard and its widgets for administrators.
        if (! $this->dashboardService->isAdmin($user)) {
            if ($user->hasRole('Commercial')) {
                $userId = $user->getKey();

                $clientQuery = Client::query()->where(function ($query) use ($userId) {
                    $query->where('assigned_to', $userId)
                        ->orWhere('created_by', $userId);
                });
                $appointmentQuery = Appointment::query()
                    ->where('user_id', $userId)
                    ->whereDate('appointment_date', '>=', today());
                $taskQuery = Task::query()
                    ->where(function ($query) use ($userId) {
                        $query->where('assigned_to', $userId)
                            ->orWhere('created_by', $userId);
                    })
                    ->whereNull('completed_at')
                    ->whereNotIn('status', ['annulée', 'terminée']);
                $propertyQuery = Property::query()->forUser($user);
                $inquiryQuery = Inquiry::query()->where('assigned_to', $userId);

                $clientCount = (clone $clientQuery)->count();
                $appointmentCount = (clone $appointmentQuery)->count();
                $taskCount = (clone $taskQuery)->count();
                $propertyCount = (clone $propertyQuery)->count();
                $inquiryCount = (clone $inquiryQuery)->count();

                $clients = (clone $clientQuery)
                    ->with(['propertyType'])
                    ->latest()
                    ->limit(6)
                    ->get();

                $appointments = (clone $appointmentQuery)
                    ->with(['client', 'property'])
                    ->orderBy('appointment_date')
                    ->orderBy('start_time')
                    ->limit(6)
                    ->get();

                $tasks = (clone $taskQuery)
                    ->orderByRaw('due_date IS NULL')
                    ->orderBy('due_date')
                    ->limit(6)
                    ->get();

                $properties = (clone $propertyQuery)
                    ->with(['phase.project', 'propertyType', 'propertyStatus', 'coverImage'])
                    ->latest()
                    ->limit(6)
                    ->get();

                $inquiries = (clone $inquiryQuery)
                    ->with(['client', 'property', 'project'])
                    ->latest()
                    ->limit(6)
                    ->get();

                return view('dashboard.commercial', compact(
                    'user',
                    'clients',
                    'appointments',
                    'tasks',
                    'properties',
                    'inquiries',
                    'clientCount',
                    'appointmentCount',
                    'taskCount',
                    'propertyCount',
                    'inquiryCount'
                ));
            }

            if ($user->hasRole('Comptable')) {
                $userId = $user->getKey();

                $transactionQuery = Transaction::query()->where('user_id', $userId);
                $transactions = (clone $transactionQuery)
                    ->latest()
                    ->limit(8)
                    ->get(['id', 'reference', 'status', 'sale_price', 'created_at']);

                $clientQuery = Client::query()->where(function ($query) use ($userId) {
                    $query->where('assigned_to', $userId)
                        ->orWhere('created_by', $userId);
                });

                return view('dashboard.accounting', [
                    'user' => $user,
                    'transactions' => $transactions,
                    'transactionCount' => (clone $transactionQuery)->count(),
                    'clientCount' => $clientQuery->count(),
                ]);
            }

            // Client accounts use the original dashboard layout with a client-safe view.
            $properties = Property::published()
                ->with(['phase.project', 'propertyType', 'propertyStatus', 'coverImage'])
                ->latest()
                ->limit(6)
                ->get();

            return view('dashboard', [
                'clientDashboard' => true,
                'user' => $user,
                'properties' => $properties,
            ]);
        }

        $widgets = $this->widgetService->getVisibleWidgets();
        $chartWidgets = collect($widgets)
            ->whereIn('type', ['bar_chart', 'line_chart', 'doughnut_chart'])
            ->values();

        $data = [
            'widgets' => $widgets,
            'chartWidgets' => $chartWidgets,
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
