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
        if (! $client && $user) {
            $client = Client::where('user_id', $user->id)->first()
                ?? ($user->email ? Client::where('email', $user->email)->first() : null);
            if ($client && ! $client->user_id) {
                $client->user_id = $user->id;
                $client->save();
            }
        }

        $acquisitionTypes = ['purchase', 'reservation'];

        $filter = $request->query('type', 'all');

        // Match inquiries linked to the user either via client_id OR via details->account->user_id / email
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
                if ($user->email) {
                    $q->orWhere('details->customer->email', $user->email);
                    $q->orWhere('details->account->email', $user->email);
                }
            })
            ->latest();

        $query = clone $baseQuery;

        if ($filter !== 'all' && in_array($filter, $acquisitionTypes, true)) {
            $query->where('inquiry_type', $filter);
        }

        $inquiries = $query->paginate(12)->withQueryString();

        // Pour chaque Inquiry, charger la transaction éligible associée s'il en existe une
        $inquiries->getCollection()->transform(function ($inq) use ($client) {
            $inq->eligible_transaction = null;
            $inq->signed_document = null;

            if ($client && $inq->property_id) {
                $tx = Transaction::where('client_id', $client->id)
                    ->where('property_id', $inq->property_id)
                    ->whereIn('status', [
                        Transaction::STATUS_RESERVATION,
                        Transaction::STATUS_CONTRAT_SIGNE,
                        Transaction::STATUS_PAIEMENT,
                        Transaction::STATUS_VENDU,
                    ])
                    ->latest()
                    ->first();

                if ($tx) {
                    $inq->eligible_transaction = $tx;

                    if (in_array($tx->status, [Transaction::STATUS_CONTRAT_SIGNE, Transaction::STATUS_PAIEMENT, Transaction::STATUS_VENDU], true)) {
                        $signedDoc = $tx->documents()
                            ->whereHas('category', function ($cq) {
                                $cq->where('slug', 'contrat');
                            })
                            ->latest()
                            ->first();

                        if ($signedDoc) {
                            $inq->signed_document = $signedDoc;
                        }
                    }
                }
            }

            return $inq;
        });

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
     * Génère et télécharge le projet de contrat officiel (PDF) pour une transaction éligible.
     */
    public function downloadContractDraftPdf(Request $request, Transaction $transaction)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $client = $user->client;
        if (! $client && $user) {
            $client = Client::where('user_id', $user->id)->first()
                ?? ($user->email ? Client::where('email', $user->email)->first() : null);
            if ($client && ! $client->user_id) {
                $client->user_id = $user->id;
                $client->save();
            }
        }

        // Sécurité stricte : vérifier que la transaction appartient bien au client connecté
        $isOwner = $client && (int) $transaction->client_id === (int) $client->id;
        $isStaff = $user->hasAnyRole(['Super Administrateur', 'Administrateur', 'Commercial']);

        if (! $isOwner && ! $isStaff) {
            abort(403, 'Accès non autorisé à cette transaction.');
        }

        // Éligibilité du statut de la transaction
        $eligibleStatuses = [
            Transaction::STATUS_RESERVATION,
            Transaction::STATUS_CONTRAT_SIGNE,
            Transaction::STATUS_PAIEMENT,
            Transaction::STATUS_VENDU,
        ];

        if (! in_array($transaction->status, $eligibleStatuses, true)) {
            abort(403, 'Le statut actuel de cette transaction ne permet pas de générer un projet de contrat.');
        }

        // Charger les relations nécessaires
        $transaction->loadMissing([
            'client',
            'property.coverImage',
            'property.propertyType',
            'property.phase.project',
            'paymentMethod',
        ]);

        $property = $transaction->property;
        if (! $property) {
            abort(404, 'Le bien lié à cette transaction est introuvable.');
        }

        // Trouver l'inquiry d'acquisition originale pour enrichir avec les données client soumises
        $inquiry = Inquiry::query()
            ->where('property_id', $property->id)
            ->whereIn('inquiry_type', ['purchase', 'reservation'])
            ->where(function ($q) use ($transaction) {
                $q->where('client_id', $transaction->client_id);
                if ($transaction->client?->user_id) {
                    $q->orWhere('details->account->user_id', $transaction->client->user_id);
                }
            })
            ->latest()
            ->first();

        // Déterminer le type de document
        // Si la transaction est en réservation ou l'inquiry est une réservation
        $isReservation = ($transaction->status === Transaction::STATUS_RESERVATION)
            || ($inquiry && $inquiry->inquiry_type === 'reservation');

        $documentTitle = $isReservation
            ? 'PROJET DE CONTRAT DE RÉSERVATION'
            : 'PROJET DE CONTRAT D\'ACQUISITION';

        $template = $isReservation
            ? 'contracts.project-reservation'
            : 'contracts.project-acquisition';

        // Extraction des données de l'inquiry
        $details = $inquiry?->details ?? [];
        $customer = $details['customer'] ?? [
            'first_name' => $transaction->client->first_name,
            'last_name' => $transaction->client->last_name,
            'email' => $transaction->client->email,
            'phone' => $transaction->client->phone,
            'city' => $transaction->client->city,
            'address' => $transaction->client->address,
        ];
        $buyer = $details['buyer'] ?? ['type' => 'individual'];
        $coAcquirer = $details['co_acquirer'] ?? null;
        $financing = $details['financing'] ?? [
            'mode' => $transaction->paymentMethod?->name ?? 'Non spécifié',
            'estimated_budget' => $transaction->client->budget,
        ];
        $purchase = $details['purchase'] ?? [];
        $reservation = $details['reservation'] ?? [];

        // Données d'identité de l'entreprise
        $companyName = setting('company_name', config('app.name', 'CRM Immobilier'));
        $companyAddress = setting('company_address', '');
        $companyPhone = setting('company_phone', '');
        $companyEmail = setting('company_email', '');
        $companyIce = setting('company_ice', '');

        $generatedAt = now();
        $docTypeSlug = $isReservation ? 'RES' : 'ACQ';
        $documentReference = 'PROJ-' . $docTypeSlug . '-' . date('Ymd') . '-' . str_pad($transaction->id, 5, '0', STR_PAD_LEFT);

        $data = [
            'documentTitle'     => $documentTitle,
            'documentReference' => $documentReference,
            'transaction'       => $transaction,
            'property'          => $property,
            'client'            => $transaction->client,
            'inquiry'           => $inquiry,
            'customer'          => $customer,
            'buyer'             => $buyer,
            'coAcquirer'        => $coAcquirer,
            'financing'         => $financing,
            'purchase'          => $purchase,
            'reservation'       => $reservation,
            'companyName'       => $companyName,
            'companyAddress'    => $companyAddress,
            'companyPhone'      => $companyPhone,
            'companyEmail'      => $companyEmail,
            'companyIce'        => $companyIce,
            'generatedAt'       => $generatedAt,
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($template, $data);
        $pdf->setPaper('a4', 'portrait');

        $downloadFilename = ($isReservation ? 'Projet_Reservation_' : 'Projet_Acquisition_')
            . ($property->reference ?: $transaction->reference) . '.pdf';

        return $pdf->download($downloadFilename);
    }

    /**
     * Téléchargement du contrat signé existant dans la GED.
     */
    public function downloadSignedContract(Request $request, Transaction $transaction)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $client = $user->client;
        if (! $client && $user) {
            $client = Client::where('user_id', $user->id)->first()
                ?? ($user->email ? Client::where('email', $user->email)->first() : null);
            if ($client && ! $client->user_id) {
                $client->user_id = $user->id;
                $client->save();
            }
        }

        $isOwner = $client && (int) $transaction->client_id === (int) $client->id;
        $isStaff = $user->hasAnyRole(['Super Administrateur', 'Administrateur', 'Commercial']);

        if (! $isOwner && ! $isStaff) {
            abort(403, 'Accès non autorisé à cette transaction.');
        }

        $signedDoc = $transaction->documents()
            ->whereHas('category', function ($cq) {
                $cq->where('slug', 'contrat');
            })
            ->latest()
            ->first();

        if (! $signedDoc || ! \Illuminate\Support\Facades\Storage::disk('private')->exists($signedDoc->path)) {
            return back()->with('error', 'Le contrat signé n\'est pas encore disponible pour cette transaction.');
        }

        return \Illuminate\Support\Facades\Storage::disk('private')->download(
            $signedDoc->path,
            $signedDoc->original_name ?: ('Contrat_Signe_' . $transaction->reference . '.pdf')
        );
    }

    /**
     * Génère et télécharge le projet de contrat officiel (PDF) directement depuis une demande d'achat ou de réservation.
     */
    public function downloadInquiryContractDraftPdf(Request $request, Inquiry $inquiry)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $client = $user->client;
        if (! $client && $user) {
            $client = Client::where('user_id', $user->id)->first()
                ?? ($user->email ? Client::where('email', $user->email)->first() : null);
            if ($client && ! $client->user_id) {
                $client->user_id = $user->id;
                $client->save();
            }
        }

        $isOwner = ($client && (int) $inquiry->client_id === (int) $client->id)
            || (($inquiry->details['account']['user_id'] ?? null) == $user->id)
            || ($user->email && (($inquiry->details['customer']['email'] ?? null) === $user->email || ($inquiry->details['account']['email'] ?? null) === $user->email));
        $isStaff = $user->hasAnyRole(['Super Administrateur', 'Administrateur', 'Commercial']);

        if (! $isOwner && ! $isStaff) {
            abort(403, 'Accès non autorisé à cette demande.');
        }

        if (! in_array($inquiry->inquiry_type, ['purchase', 'reservation'], true)) {
            abort(403, 'Cette demande ne permet pas de générer un projet de contrat.');
        }

        // Si une transaction éligible existe déjà pour ce client et ce bien, l'utiliser en priorité
        if ($client && $inquiry->property_id) {
            $existingTx = Transaction::where('client_id', $client->id)
                ->where('property_id', $inquiry->property_id)
                ->whereIn('status', [
                    Transaction::STATUS_RESERVATION,
                    Transaction::STATUS_CONTRAT_SIGNE,
                    Transaction::STATUS_PAIEMENT,
                    Transaction::STATUS_VENDU,
                ])
                ->latest()
                ->first();

            if ($existingTx) {
                return $this->downloadContractDraftPdf($request, $existingTx);
            }
        }

        $property = $inquiry->property;
        if (! $property) {
            abort(404, 'Le bien lié à cette demande est introuvable.');
        }

        $property->loadMissing([
            'coverImage',
            'propertyType',
            'phase.project',
        ]);

        $details = $inquiry->details ?? [];
        $isReservation = ($inquiry->inquiry_type === 'reservation');

        $documentTitle = $isReservation
            ? 'PROJET DE CONTRAT DE RÉSERVATION'
            : 'PROJET DE CONTRAT D\'ACQUISITION';

        $template = $isReservation
            ? 'contracts.project-reservation'
            : 'contracts.project-acquisition';

        $customer = $details['customer'] ?? [
            'first_name' => $client?->first_name ?? $user->name,
            'last_name' => $client?->last_name ?? '',
            'email' => $client?->email ?? $user->email,
            'phone' => $client?->phone ?? '',
            'city' => $client?->city ?? '',
            'address' => $client?->address ?? '',
        ];
        $buyer = $details['buyer'] ?? ['type' => 'individual'];
        $coAcquirer = $details['co_acquirer'] ?? null;
        $financing = $details['financing'] ?? [
            'mode' => 'Non spécifié',
            'estimated_budget' => $client?->budget ?? $property->price,
        ];
        $purchase = $details['purchase'] ?? [];
        $reservation = $details['reservation'] ?? [];

        $salePrice = (float) ($property->price ?? ($details['property_snapshot']['price'] ?? 0));
        $resAmount = isset($reservation['amount']) && is_numeric($reservation['amount'])
            ? (float) $reservation['amount']
            : ($isReservation ? round($salePrice * 0.05, 2) : null);

        $virtualTransaction = new Transaction([
            'reference' => 'DEM-' . $inquiry->reference,
            'sale_price' => $salePrice,
            'reservation_amount' => $resAmount,
            'status' => $isReservation ? Transaction::STATUS_RESERVATION : Transaction::STATUS_PROSPECT,
        ]);
        $virtualTransaction->id = $inquiry->id;

        $clientModel = $client ?? new Client([
            'first_name' => $customer['first_name'] ?? $user->name,
            'last_name' => $customer['last_name'] ?? '',
            'email' => $customer['email'] ?? $user->email,
            'phone' => $customer['phone'] ?? '',
            'address' => $customer['address'] ?? '',
            'city' => $customer['city'] ?? '',
        ]);
        $virtualTransaction->setRelation('client', $clientModel);
        $virtualTransaction->setRelation('property', $property);

        // Données d'identité de l'entreprise
        $companyName = setting('company_name', config('app.name', 'CRM Immobilier'));
        $companyAddress = setting('company_address', '');
        $companyPhone = setting('company_phone', '');
        $companyEmail = setting('company_email', '');
        $companyIce = setting('company_ice', '');

        $generatedAt = now();
        $docTypeSlug = $isReservation ? 'RES' : 'ACQ';
        $documentReference = 'PROJ-' . $docTypeSlug . '-' . date('Ymd') . '-' . str_pad($inquiry->id, 5, '0', STR_PAD_LEFT);

        $data = [
            'documentTitle'     => $documentTitle,
            'documentReference' => $documentReference,
            'transaction'       => $virtualTransaction,
            'property'          => $property,
            'client'            => $clientModel,
            'inquiry'           => $inquiry,
            'customer'          => $customer,
            'buyer'             => $buyer,
            'coAcquirer'        => $coAcquirer,
            'financing'         => $financing,
            'purchase'          => $purchase,
            'reservation'       => $reservation,
            'companyName'       => $companyName,
            'companyAddress'    => $companyAddress,
            'companyPhone'      => $companyPhone,
            'companyEmail'      => $companyEmail,
            'companyIce'        => $companyIce,
            'generatedAt'       => $generatedAt,
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($template, $data);
        $pdf->setPaper('a4', 'portrait');

        $downloadFilename = ($isReservation ? 'Projet_Reservation_' : 'Projet_Acquisition_')
            . ($property->reference ?: $inquiry->reference) . '.pdf';

        return $pdf->download($downloadFilename);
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
