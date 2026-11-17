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
     * Page "Mes biens" — espace client.
     * Shows acquisition inquiries (purchase / reservation) belonging
     * to the authenticated user's linked Client.
     */
    public function myProperties(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $client = $user->client;

        $acquisitionTypes = ['purchase', 'reservation'];

        $filter = $request->query('type', 'all');

        // Match inquiries linked to the user either via client_id OR via details->account->user_id
        $baseQuery = Inquiry::query()
            ->with([
                'property.coverImage',
                'property.propertyType',
                'property.phase.project',
                'property.propertyStatus',
            ])
            ->whereIn('inquiry_type', $acquisitionTypes)
            ->whereNotNull('property_id')
            ->where(function ($q) use ($user, $client) {
                if ($client) {
                    $q->where('client_id', $client->id);
                }
                $q->orWhere('details->account->user_id', $user->id);
            })
            ->latest();

        $query = clone $baseQuery;

        if ($filter !== 'all' && in_array($filter, $acquisitionTypes, true)) {
            $query->where('inquiry_type', $filter);
        }

        $inquiries = $query->paginate(12)->withQueryString();

        // Counts for summary cards (all, ignoring current filter)
        $allInquiries = $baseQuery->get();

        $summary = [
            'total'        => $allInquiries->count(),
            'achats'       => $allInquiries->where('inquiry_type', 'purchase')->count(),
            'reservations' => $allInquiries->where('inquiry_type', 'reservation')->count(),
        ];

        return view('dashboard.my-properties', [
            'clientDashboard' => true,
            'user'            => $user,
            'client'          => $client,
            'inquiries'       => $inquiries,
            'summary'         => $summary,
            'filter'          => $filter,
        ]);
    }

    /**
     * Téléchargement de la fiche PDF Cartouche du bien associé.
     */
    public function downloadCartoushPdf(Request $request, Property $property)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $client = $user->client;

        // Vérifier que l'utilisateur a bien une relation (achat ou réservation) avec cette propriété
        $hasInquiry = Inquiry::query()
            ->whereIn('inquiry_type', ['purchase', 'reservation'])
            ->where('property_id', $property->id)
            ->where(function ($q) use ($user, $client) {
                if ($client) {
                    $q->where('client_id', $client->id);
                }
                $q->orWhere('details->account->user_id', $user->id);
            })
            ->exists();

        if (! $hasInquiry && ! $user->hasAnyRole(['Super Administrateur', 'Administrateur', 'Commercial'])) {
            abort(403, 'Accès non autorisé à ce document.');
        }

        $cartoushDir = base_path('CARTOUSH');

        // Chercher le fichier PDF par référence ou maquette_reference
        $candidateNames = array_unique(array_filter([
            $property->reference,
            $property->maquette_reference,
            strtoupper($property->reference),
            strtolower($property->reference),
        ]));

        $foundFilePath = null;
        foreach ($candidateNames as $name) {
            $path = $cartoushDir . DIRECTORY_SEPARATOR . $name . '.pdf';
            if (file_exists($path)) {
                $foundFilePath = $path;
                break;
            }
        }

        if (! $foundFilePath) {
            return back()->with('error', 'La fiche descriptive (PDF) pour ce bien n\'est pas disponible actuellement.');
        }

        $downloadFilename = 'Fiche_' . ($property->reference ?: 'Bien_' . $property->id) . '.pdf';

        return response()->download($foundFilePath, $downloadFilename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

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
