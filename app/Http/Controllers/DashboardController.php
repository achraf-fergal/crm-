<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\DashboardWidgetService;
use App\Services\MaquetteContractImageResolver;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    /**
     * Vérifie de manière sécurisée si la colonne inquiry_id existe dans la table transactions.
     */
    private static function hasInquiryIdColumn(): bool
    {
        static $hasColumn = null;
        if ($hasColumn === null) {
            $hasColumn = Schema::hasTable('transactions') && Schema::hasColumn('transactions', 'inquiry_id');
        }
        return $hasColumn;
    }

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

        // P1.6: Établissement strict de la relation User -> Client sans mutation sur requête GET ni lookup par email
        $client = $user->client ?? Client::where('user_id', $user->id)->first();

        $acquisitionTypes = ['purchase', 'reservation'];

        $filter = $request->query('type', 'all');

        // P1.6: Filtrer strictement par client_id ou account user_id sans fuite de données par email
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
                    $q->where('client_id', $client->id)
                        ->orWhere('details->account->user_id', $user->id);
                } else {
                    $q->where('details->account->user_id', $user->id);
                }
            })
            ->latest();

        $query = clone $baseQuery;

        if ($filter !== 'all' && in_array($filter, $acquisitionTypes, true)) {
            $query->where('inquiry_type', $filter);
        }

        $inquiries = $query->paginate(12)->withQueryString();

        // Pour chaque Inquiry, charger la transaction éligible associée s'il en existe une
        $eligibleStatuses = [
            Transaction::STATUS_RESERVATION,
            Transaction::STATUS_CONTRAT_SIGNE,
            Transaction::STATUS_PAIEMENT,
            Transaction::STATUS_VENDU,
        ];

        $inquiries->getCollection()->transform(function ($inq) use ($client, $user, $eligibleStatuses) {
            $inq->eligible_transaction = null;
            $inq->signed_document = null;

            $resolvedClient = $client ?? $inq->client ?? ($inq->client_id ? Client::find($inq->client_id) : null);

            if ($inq->property_id && ($resolvedClient || $user)) {
                $tx = null;

                // 1. Chercher d'abord par lien direct exact transaction.inquiry_id si la colonne existe
                if (self::hasInquiryIdColumn()) {
                    $txQuery = Transaction::where('inquiry_id', $inq->id)
                        ->whereIn('status', $eligibleStatuses);

                    if ($resolvedClient) {
                        $txQuery->where('client_id', $resolvedClient->id);
                    }
                    $tx = $txQuery->first();
                }

                // 2. Si non trouvé par inquiry_id direct, vérifier si ce client détient une transaction active sur ce même bien
                // (ex: si le client a soumis plusieurs demandes d'achat/réservation sur le même appartement et qu'une seule a été approuvée)
                if (! $tx && $resolvedClient) {
                    $tx = Transaction::where('client_id', $resolvedClient->id)
                        ->where('property_id', $inq->property_id)
                        ->whereIn('status', $eligibleStatuses)
                        ->latest()
                        ->first();
                }

                if ($tx) {
                    $inq->eligible_transaction = $tx;

                    if (in_array($tx->status, [Transaction::STATUS_CONTRAT_SIGNE, Transaction::STATUS_PAIEMENT, Transaction::STATUS_VENDU], true)) {
                        $signedDoc = $tx->documents()
                            ->whereHas('category', function ($cq) {
                                $cq->where('slug', 'contrat');
                            })
                            ->where('title', 'not like', 'Projet de contrat%')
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

        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);
        $isAssignedCommercial = $user->hasRole('Commercial') && (
            $property->phase?->project?->agents()->where('users.id', $user->id)->exists()
        );

        if (! $hasInquiry && ! $isAdmin && ! $isAssignedCommercial) {
            abort(403, 'Accès non autorisé à ce document.');
        }

        $cartoushDirectories = array_filter([
            base_path('CARTOUSH'),
            base_path('crm-immobilier/CARTOUSH'),
        ], 'is_dir');

        // Chercher le fichier PDF par référence ou maquette_reference
        $candidateNames = array_unique(array_filter([
            $property->reference,
            $property->maquette_reference,
            strtoupper($property->reference),
            strtolower($property->reference),
        ]));

        $foundFilePath = null;
        foreach ($candidateNames as $name) {
            foreach ($cartoushDirectories as $cartoushDir) {
                $path = $cartoushDir . DIRECTORY_SEPARATOR . $name . '.pdf';
                if (is_file($path)) {
                    $foundFilePath = $path;
                    break 2;
                }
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
    public function downloadContractDraftPdf(
        Request $request,
        Transaction $transaction,
        MaquetteContractImageResolver $imageResolver
    ) {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // P1.6: Établissement strict de la relation User -> Client sans mutation sur requête GET ni lookup par email
        $client = $user->client ?? Client::where('user_id', $user->id)->first();

        // Sécurité stricte : vérifier que la transaction appartient bien au client connecté
        $isOwner = $client && (int) $transaction->client_id === (int) $client->id;
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);
        $isAssignedCommercial = $user->hasRole('Commercial') && (
            (int) $transaction->user_id === (int) $user->id ||
            $transaction->property?->phase?->project?->agents()->where('users.id', $user->id)->exists()
        );

        if (! $isOwner && ! $isAdmin && ! $isAssignedCommercial) {
            abort(403, 'Accès non autorisé à cette transaction.');
        }

        // Éligibilité du statut de la transaction (P1.4)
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
        $relations = [
            'client',
            'property.coverImage',
            'property.propertyType',
            'property.phase.project',
            'paymentMethod',
        ];
        if (self::hasInquiryIdColumn()) {
            $relations[] = 'inquiry';
        }
        $transaction->loadMissing($relations);

        $property = $transaction->property;
        if (! $property) {
            abort(404, 'Le bien lié à cette transaction est introuvable.');
        }

        // P1.5: Résolution exacte de la demande d'origine sans latest()->first()
        // 1. Lien direct prioritaire si la colonne existe
        $inquiry = null;
        if (self::hasInquiryIdColumn()) {
            $inquiry = $transaction->inquiry;
        }

        // 2. Fallback pour transactions historiques ou avant migration : réconciliation sans ambiguïté
        if (! $inquiry && $transaction->client_id && $transaction->property_id) {
            $matchingInquiries = Inquiry::query()
                ->where('client_id', $transaction->client_id)
                ->where('property_id', $transaction->property_id)
                ->whereIn('inquiry_type', ['purchase', 'reservation'])
                ->get();

            if ($matchingInquiries->count() === 1) {
                $inquiry = $matchingInquiries->first();
            } else {
                // Prioriser la demande validée commercialement
                $inquiry = $matchingInquiries->first(function ($item) use ($transaction) {
                    return data_get($item->details, 'commercial_validation.transaction_id') == $transaction->id
                        || data_get($item->details, 'commercial_validation.status') === 'approved';
                }) ?? $matchingInquiries->first();
            }
        }

        // Déterminer le type de document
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
            'first_name' => $transaction->client?->first_name ?? $user->name,
            'last_name' => $transaction->client?->last_name ?? '',
            'email' => $transaction->client?->email ?? $user->email,
            'phone' => $transaction->client?->phone ?? '',
            'city' => $transaction->client?->city ?? '',
            'address' => $transaction->client?->address ?? '',
        ];
        $buyer = $details['buyer'] ?? ['type' => 'individual'];
        $coAcquirer = $details['co_acquirer'] ?? null;
        $financing = $details['financing'] ?? [
            'mode' => $transaction->paymentMethod?->name ?? 'À convenir avec le promoteur',
            'estimated_budget' => $transaction->client?->budget ?? null,
        ];
        $purchase = $details['purchase'] ?? [];
        $reservation = $details['reservation'] ?? [];

        // Part A: Résolution stricte des illustrations 2D et 3D
        $images = $imageResolver->resolve($property);

        // Données d'identité de l'entreprise (P2.2)
        $companyName = setting('company_name', config('app.name', 'CRM Immobilier'));
        $companyAddress = setting('company_address', '');
        $companyPhone = setting('company_phone', '');
        $companyEmail = setting('company_email', '');
        $companyIce = setting('company_ice', '');
        $companyRc = setting('company_rc', '');
        $companyIf = setting('company_if', '');
        $companyRepresentative = setting('company_representative', '');

        // P2.4: Référence unique, version et historique GED
        $docTypeSlug = $isReservation ? 'RES' : 'ACQ';
        $previousDraftsCount = $transaction->documents()
            ->where('title', 'like', 'Projet de contrat%')
            ->count();
        $versionNumber = $previousDraftsCount + 1;

        $generatedAt = now();
        $documentReference = 'PROJ-' . $docTypeSlug . '-' . date('Ymd') . '-' . str_pad($transaction->id, 5, '0', STR_PAD_LEFT) . '-V' . $versionNumber;

        $data = [
            'documentTitle'         => $documentTitle,
            'documentReference'     => $documentReference,
            'versionNumber'         => $versionNumber,
            'transaction'           => $transaction,
            'property'              => $property,
            'client'                => $transaction->client,
            'inquiry'               => $inquiry,
            'customer'              => $customer,
            'buyer'                 => $buyer,
            'coAcquirer'            => $coAcquirer,
            'financing'             => $financing,
            'purchase'              => $purchase,
            'reservation'           => $reservation,
            'images'                => $images,
            'companyName'           => $companyName,
            'companyAddress'        => $companyAddress,
            'companyPhone'          => $companyPhone,
            'companyEmail'          => $companyEmail,
            'companyIce'            => $companyIce,
            'companyRc'             => $companyRc,
            'companyIf'             => $companyIf,
            'companyRepresentative' => $companyRepresentative,
            'generatedAt'           => $generatedAt,
        ];

        $pdf = Pdf::loadView($template, $data);
        $pdf->setPaper('a4', 'portrait');
        $pdfOutput = $pdf->output();

        // P2.4: Sauvegarde du projet dans la GED privée sans écraser les versions antérieures
        $draftCategory = DocumentCategory::where('slug', 'contrat')->first();
        if ($draftCategory) {
            $storagePath = 'contracts/drafts/' . $documentReference . '.pdf';
            Storage::disk('private')->put($storagePath, $pdfOutput);

            Document::create([
                'reference'            => Document::generateReference(),
                'documentable_type'    => Transaction::class,
                'documentable_id'      => $transaction->id,
                'document_category_id' => $draftCategory->id,
                'title'                => 'Projet de contrat ' . ($isReservation ? 'de réservation' : 'd\'acquisition') . " (V{$versionNumber})",
                'original_name'        => ($isReservation ? 'Projet_Reservation_' : 'Projet_Acquisition_')
                    . ($property->reference ?: $transaction->reference) . "_V{$versionNumber}.pdf",
                'path'                 => $storagePath,
                'mime_type'            => 'application/pdf',
                'size'                 => strlen($pdfOutput),
                'notes'                => json_encode([
                    'type'               => 'draft',
                    'version'            => $versionNumber,
                    'document_reference' => $documentReference,
                    'generated_at'       => $generatedAt->toIso8601String(),
                ]),
                'uploaded_by'          => $user->id,
            ]);
        }

        $downloadFilename = ($isReservation ? 'Projet_Reservation_' : 'Projet_Acquisition_')
            . ($property->reference ?: $transaction->reference) . '.pdf';

        return response()->streamDownload(
            function () use ($pdfOutput) {
                echo $pdfOutput;
            },
            $downloadFilename,
            [
                'Content-Type' => 'application/pdf',
            ]
        );
    }

    /**
     * Téléchargement du contrat signé existant dans la GED.
     */
    public function downloadSignedContract(Request $request, Transaction $transaction)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // P1.6: Établissement strict de la relation User -> Client sans mutation sur requête GET ni lookup par email
        $client = $user->client ?? Client::where('user_id', $user->id)->first();

        $isOwner = $client && (int) $transaction->client_id === (int) $client->id;
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);
        $isAssignedCommercial = $user->hasRole('Commercial') && (
            (int) $transaction->user_id === (int) $user->id ||
            $transaction->property?->phase?->project?->agents()->where('users.id', $user->id)->exists()
        );

        if (! $isOwner && ! $isAdmin && ! $isAssignedCommercial) {
            abort(403, 'Accès non autorisé à cette transaction.');
        }

        $signedDoc = $transaction->documents()
            ->whereHas('category', function ($cq) {
                $cq->where('slug', 'contrat');
            })
            ->where('title', 'not like', 'Projet de contrat%')
            ->latest()
            ->first();

        if (! $signedDoc || ! Storage::disk('private')->exists($signedDoc->path)) {
            return back()->with('error', 'Le contrat signé n\'est pas encore disponible pour cette transaction.');
        }

        return Storage::disk('private')->download(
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

        // P1.6: Établissement strict de la relation User -> Client sans mutation sur requête GET ni lookup par email
        $client = $user->client ?? Client::where('user_id', $user->id)->first();

        $isOwner = ($client && (int) $inquiry->client_id === (int) $client->id)
            || (($inquiry->details['account']['user_id'] ?? null) == $user->id);
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);
        $isAssignedCommercial = $user->hasRole('Commercial') && (
            (int) $inquiry->user_id === (int) $user->id ||
            $inquiry->property?->phase?->project?->agents()->where('users.id', $user->id)->exists()
        );

        if (! $isOwner && ! $isAdmin && ! $isAssignedCommercial) {
            abort(403, 'Accès non autorisé à cette demande.');
        }

        if (! in_array($inquiry->inquiry_type, ['purchase', 'reservation'], true)) {
            abort(403, 'Cette demande ne permet pas de générer un projet de contrat.');
        }

        // P1.4 & P1.5: Recherche d'une transaction éligible liée
        // 1. Lien direct exact transaction.inquiry_id si la colonne existe
        $eligibleStatuses = [
            Transaction::STATUS_RESERVATION,
            Transaction::STATUS_CONTRAT_SIGNE,
            Transaction::STATUS_PAIEMENT,
            Transaction::STATUS_VENDU,
        ];

        $eligibleTx = null;
        if (self::hasInquiryIdColumn()) {
            $eligibleTx = Transaction::where('inquiry_id', $inquiry->id)
                ->whereIn('status', $eligibleStatuses)
                ->first();
        }

        // 2. Si la demande spécifique n'a pas de lien direct mais que ce client détient une transaction active sur ce même bien
        if (! $eligibleTx && $client && $inquiry->property_id) {
            $eligibleTx = Transaction::where('client_id', $client->id)
                ->where('property_id', $inquiry->property_id)
                ->whereIn('status', $eligibleStatuses)
                ->latest()
                ->first();
        }

        if ($eligibleTx) {
            return $this->downloadContractDraftPdf($request, $eligibleTx, app(MaquetteContractImageResolver::class));
        }

        // P1.4: Une demande sans transaction éligible approuvée ne peut pas générer de projet de contrat
        return redirect()->route('dashboard.my-properties')
            ->with('info', 'Le projet de contrat sera disponible dès la validation commerciale de votre demande par le promoteur.');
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

                // Demandes d'achat et de réservation en attente d'accord commercial
                $pendingAcquisitionsQuery = Inquiry::query()
                    ->whereIn('inquiry_type', ['purchase', 'reservation'])
                    ->whereIn('status', ['new', 'assigned', 'in_progress'])
                    ->where(function ($q) use ($userId) {
                        $q->where('assigned_to', $userId)
                            ->orWhereNull('assigned_to')
                            ->orWhereHas('project.agents', function ($agentQ) use ($userId) {
                                $agentQ->where('users.id', $userId);
                            });
                    })
                    ->where(function ($q) {
                        $q->whereNull('details->commercial_validation->status')
                            ->orWhere('details->commercial_validation->status', 'pending');
                    });

                $clientCount = (clone $clientQuery)->count();
                $appointmentCount = (clone $appointmentQuery)->count();
                $taskCount = (clone $taskQuery)->count();
                $propertyCount = (clone $propertyQuery)->count();
                $inquiryCount = (clone $inquiryQuery)->count();
                $pendingAcquisitionsCount = (clone $pendingAcquisitionsQuery)->count();

                $pendingAcquisitions = (clone $pendingAcquisitionsQuery)
                    ->with(['client', 'property.phase.project'])
                    ->latest()
                    ->limit(5)
                    ->get();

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
                    'inquiryCount',
                    'pendingAcquisitionsCount',
                    'pendingAcquisitions'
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
