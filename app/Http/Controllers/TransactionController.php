<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\PaymentMethod;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionPropertyStatusSynchronizer;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:transactions.view', only: ['index', 'show']),
            new Middleware('permission:transactions.create', only: ['create', 'store']),
            new Middleware('permission:transactions.edit', only: ['edit', 'update']),
            new Middleware('permission:transactions.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des transactions
     */
    public function index(Request $request)
    {
        $allowedStatuses = [
            Transaction::STATUS_PROSPECT,
            Transaction::STATUS_NEGOCIATION,
            Transaction::STATUS_RESERVATION,
            Transaction::STATUS_CONTRAT_SIGNE,
            Transaction::STATUS_PAIEMENT,
            Transaction::STATUS_VENDU,
            Transaction::STATUS_ANNULE,
        ];

        $search = $request->input('search');
        $status = in_array($request->input('status'), $allowedStatuses, true) ? $request->input('status') : null;
        $clientId = $request->input('client_id');
        $propertyId = $request->input('property_id');
        $projectId = $request->input('project_id');
        $commercialId = $request->input('commercial_id');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $user = auth()->user();
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

        // Seuls les administrateurs peuvent filtrer par commercial
        $filterCommercialId = $isAdmin ? $commercialId : null;

        $commercials = $isAdmin
            ? User::role('Commercial')->orderBy('name')->get(['id', 'name'])
            : collect();

        $projects = Project::forUser($user)
            ->orderBy('label')
            ->get(['id', 'reference', 'label']);

        // Base query avec scoping de sécurité
        $scopedBase = Transaction::query()
            ->when(! $isAdmin, function ($query) use ($user) {
                $query->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                        ->orWhere('created_by', $user->id);
                });
            });

        // Statistiques légères basées sur le périmètre autorisé
        $statsCounts = (clone $scopedBase)
            ->selectRaw("
                COUNT(*) as total,
                COUNT(CASE WHEN status IN ('reservation', 'contrat_signe', 'paiement') THEN 1 END) as reservations,
                COUNT(CASE WHEN status = 'vendu' THEN 1 END) as vendus,
                COUNT(CASE WHEN status = 'annule' THEN 1 END) as annules
            ")
            ->first();

        $stats = [
            'total' => $statsCounts->total ?? 0,
            'reservations' => $statsCounts->reservations ?? 0,
            'vendus' => $statsCounts->vendus ?? 0,
            'annules' => $statsCounts->annules ?? 0,
        ];

        $transactions = (clone $scopedBase)
            ->with([
                'client',
                'property.phase.project',
                'property.propertyType',
                'property.propertyStatus',
                'user',
                'paymentMethod',
            ])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('client', function ($sub) use ($search) {
                            $sub->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        })
                        ->orWhereHas('property', function ($sub) use ($search) {
                            $sub->where('reference', 'like', "%{$search}%")
                                ->orWhere('title', 'like', "%{$search}%")
                                ->orWhere('maquette_reference', 'like', "%{$search}%");
                        })
                        ->orWhereHas('property.phase.project', function ($sub) use ($search) {
                            $sub->where('reference', 'like', "%{$search}%")
                                ->orWhere('label', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($filterCommercialId, function ($query) use ($filterCommercialId) {
                $query->where('user_id', $filterCommercialId);
            })
            ->when($clientId, function ($query) use ($clientId) {
                $query->where('client_id', $clientId);
            })
            ->when($propertyId, function ($query) use ($propertyId) {
                $query->where('property_id', $propertyId);
            })
            ->when($projectId, function ($query) use ($projectId) {
                $query->whereHas('property.phase', function ($q) use ($projectId) {
                    $q->where('project_id', $projectId);
                });
            })
            ->when($dateFrom, function ($query) use ($dateFrom) {
                $query->whereDate('created_at', '>=', $dateFrom);
            })
            ->when($dateTo, function ($query) use ($dateTo) {
                $query->whereDate('created_at', '<=', $dateTo);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('transactions.index', compact(
            'transactions',
            'search',
            'status',
            'clientId',
            'propertyId',
            'projectId',
            'projects',
            'commercialId',
            'commercials',
            'dateFrom',
            'dateTo',
            'stats'
        ));
    }

    private function visibleClientsQuery(User $user)
    {
        return Client::query()
            ->when(
                ! $user->hasAnyRole([
                    'Super Administrateur',
                    'Administrateur',
                ]),
                function ($query) use ($user) {
                    $query->where(function ($q) use ($user) {
                        $q->where('assigned_to', $user->id)
                          ->orWhere('created_by', $user->id);
                    });
                }
            );
    }

    private function visibleAppointmentsQuery(User $user)
    {
        return Appointment::with([
            'client',
            'property.phase.project',
            'user',
        ])
            ->when(
                ! $user->hasAnyRole([
                    'Super Administrateur',
                    'Administrateur',
                ]),
                function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                        ->whereHas('client', function ($clientQuery) use ($user) {
                            $clientQuery->where(function ($q) use ($user) {
                                $q->where('assigned_to', $user->id)
                                  ->orWhere('created_by', $user->id);
                            });
                        });
                }
            );
    }

    /**
     * Charge les projets autorisés, leurs tranches et biens disponibles pour la transaction.
     */
    private function getTransactionProjectsData($user, ?int $includePropertyId = null): array
    {
        $projects = Project::forUser($user)
            ->with([
                'agents',
                'phases' => function ($q) {
                    $q->orderBy('name');
                },
                'phases.properties' => function ($q) use ($includePropertyId) {
                    $q->where(function ($sub) use ($includePropertyId) {
                        $sub->whereHas('propertyStatus', fn ($status) => $status->where('code', 'available'));
                        if ($includePropertyId) {
                            $sub->orWhere('id', $includePropertyId);
                        }
                    })
                    ->where(function ($sub) use ($includePropertyId) {
                        $sub->whereDoesntHave('transactions', function ($txQuery) use ($includePropertyId) {
                            $txQuery->whereIn('status', [
                                Transaction::STATUS_RESERVATION,
                                Transaction::STATUS_CONTRAT_SIGNE,
                                Transaction::STATUS_PAIEMENT,
                                Transaction::STATUS_VENDU,
                            ]);
                            if ($includePropertyId) {
                                $txQuery->where('property_id', '!=', $includePropertyId);
                            }
                        });
                        if ($includePropertyId) {
                            $sub->orWhere('id', $includePropertyId);
                        }
                    })
                    ->with(['propertyType', 'propertyStatus', 'maquetteApiConnection', 'phase.project'])
                    ->orderBy('reference');
                },
            ])
            ->orderBy('label')
            ->get();

        // Si un bien spécifique est inclus (ex: en modification ou lien direct) mais son projet n'est pas dans la liste
        if ($includePropertyId) {
            $prop = Property::forUser($user)->with(['phase.project.phases', 'propertyType', 'propertyStatus', 'maquetteApiConnection'])->find($includePropertyId);
            if ($prop && $prop->phase && $prop->phase->project) {
                $proj = $prop->phase->project;
                if (! $projects->contains('id', $proj->id)) {
                    $projects->push($proj);
                }
            }
        }

        $projectsData = $projects->map(function ($project) {
            return [
                'id' => $project->id,
                'reference' => $project->reference,
                'label' => $project->label,
                'city' => $project->city,
                'phases' => $project->phases->map(function ($phase) {
                    return [
                        'id' => $phase->id,
                        'reference' => $phase->reference,
                        'name' => $phase->name,
                        'properties' => $phase->properties->map(function ($prop) {
                            $dynamic = is_array($prop->dynamic_fields) ? $prop->dynamic_fields : [];

                            return [
                                'id' => $prop->id,
                                'reference' => $prop->reference,
                                'maquette_reference' => $prop->maquette_reference ?? '',
                                'title' => $prop->title ?? '',
                                'price' => (float) $prop->price,
                                'formatted_price' => format_money($prop->price),
                                'surface' => $prop->surface ? (float) $prop->surface : null,
                                'surface_habitable' => $prop->surface_habitable ? (float) $prop->surface_habitable : null,
                                'surface_terrasse' => $prop->surface_terrasse ? (float) $prop->surface_terrasse : null,
                                'surface_cadastrale' => $prop->surface_cadastrale ? (float) $prop->surface_cadastrale : null,
                                'building' => $prop->building ?? '',
                                'apartment_number' => $prop->apartment_number ?? '',
                                'floor' => $prop->floor !== null ? (int) $prop->floor : null,
                                'architectural_type' => $prop->architectural_type ?? ($prop->propertyType?->name ?? ''),
                                'type_name' => $prop->propertyType?->name ?? '',
                                'status_code' => $prop->propertyStatus?->code ?? 'available',
                                'status_name' => $prop->propertyStatus?->name ?? 'Disponible',
                                'status_color' => $prop->propertyStatus?->color ?? '#28a745',
                                't360' => $prop->t360 ?? '',
                                'id_gesimo' => $prop->id_gesimo ?? '',
                                'has_2d' => (bool) $prop->has_2d,
                                'has_3d' => (bool) $prop->has_3d,
                                'maquette_connection_name' => $prop->maquetteApiConnection?->name ?? '',
                                'rooms' => $dynamic['rooms'] ?? $dynamic['pieces'] ?? null,
                                'bedrooms' => $dynamic['bedrooms'] ?? $dynamic['chambres'] ?? null,
                                'bathrooms' => $dynamic['bathrooms'] ?? $dynamic['salles_de_bain'] ?? null,
                                'orientation' => $dynamic['orientation'] ?? null,
                                'view' => $dynamic['view'] ?? $dynamic['vue'] ?? null,
                            ];
                        })->values(),
                    ];
                })->values(),
            ];
        })->values();

        return [$projects, $projectsData];
    }

    /**
     * Formulaire création
     */
    public function create(Request $request)
    {
        $user = auth()->user();

        $targetPropertyId = $request->property_id;

        if ($targetPropertyId) {
            $hasAccess = Property::query()
                ->whereKey($targetPropertyId)
                ->whereHas('phase.project', function ($query) use ($user) {
                    $query->forUser($user);
                })
                ->exists();

            abort_unless($hasAccess, 404);
        }

        $clients = $this->visibleClientsQuery($user)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $appointmentsQuery = $this->visibleAppointmentsQuery($user);

        $appointments = (clone $appointmentsQuery)
            ->when(
                $request->filled('client_id'),
                fn ($q) => $q->where('client_id', $request->client_id)
            )
            ->orderByDesc('appointment_date')
            ->get();

        $appointment = null;

        if ($request->filled('appointment_id')) {
            $appointment = (clone $appointmentsQuery)
                ->whereKey($request->appointment_id)
                ->firstOrFail();

            if (! $targetPropertyId && $appointment->property_id) {
                $targetPropertyId = $appointment->property_id;
            }
        }

        $users = $user->hasAnyRole([
            'Super Administrateur',
            'Administrateur',
        ])
            ? User::role('Commercial')->orderBy('name')->get()
            : collect([$user]);

        [$projects, $projectsData] = $this->getTransactionProjectsData($user, $targetPropertyId ? (int) $targetPropertyId : null);

        $properties = $projects->flatMap(fn ($prj) => $prj->phases->flatMap(fn ($phs) => $phs->properties));

        $initialProperty = $targetPropertyId ? Property::forUser($user)->with('phase.project')->find($targetPropertyId) : null;

        $transaction = new Transaction([
            'client_id' => $request->client_id ?? $appointment?->client_id,
            'property_id' => $targetPropertyId,
            'user_id' => $request->user_id ?? $appointment?->user_id ?? auth()->id(),
            'appointment_id' => $request->appointment_id,
            'status' => Transaction::STATUS_NEGOCIATION,
            'sale_price' => $initialProperty?->price ?? $appointment?->property?->price ?? null,
        ]);

        $paymentMethods = PaymentMethod::where('status', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $selectedProjectId = $initialProperty?->phase?->project_id;
        $selectedPhaseId = $initialProperty?->phase_id;
        $selectedPropertyId = $targetPropertyId;

        return view('transactions.create', compact(
            'clients',
            'projects',
            'projectsData',
            'properties',
            'users',
            'appointments',
            'paymentMethods',
            'transaction',
            'selectedProjectId',
            'selectedPhaseId',
            'selectedPropertyId'
        ));
    }

    /**
     * Enregistrement
     */
    public function store(TransactionRequest $request)
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        $userId = auth()->id();
        $ipAddress = $request->ip();

        // Project et phase sont des aides de sélection validées, on les retire du payload transaction
        unset($data['project_id'], $data['phase_id']);

        try {
            $transaction = DB::transaction(function () use ($data, $userId, $ipAddress) {
                // Verrouille le bien pour éviter les collisions concurrentes
                $property = Property::lockForUpdate()->with('propertyStatus')->findOrFail($data['property_id']);

                if ($property->propertyStatus && $property->propertyStatus->code === 'sold') {
                    throw new \InvalidArgumentException('Ce bien est déjà vendu.');
                }
                if ($property->propertyStatus?->code !== 'available') {
                    throw new \InvalidArgumentException('Ce bien n’est plus disponible.');
                }

                $hasActiveConflict = Transaction::where('property_id', $property->id)
                    ->whereIn('status', [
                        Transaction::STATUS_RESERVATION,
                        Transaction::STATUS_CONTRAT_SIGNE,
                        Transaction::STATUS_PAIEMENT,
                        Transaction::STATUS_VENDU,
                    ])
                    ->lockForUpdate()
                    ->exists();

                if ($hasActiveConflict) {
                    throw new \InvalidArgumentException('Ce bien fait déjà l\'objet d\'une réservation ou transaction active.');
                }

                $transaction = Transaction::create($data);
                app(TransactionPropertyStatusSynchronizer::class)->synchronize(
                    $transaction,
                    null,
                    null,
                    $userId,
                    $ipAddress
                );

                // Si aucune demande d'acquisition n'est liée, en créer une pour visibilité dans /commercial/validations
                if (empty($transaction->inquiry_id)) {
                    $inquiryType = ($transaction->status === Transaction::STATUS_RESERVATION) ? 'reservation' : 'purchase';
                    $isValidated = in_array($transaction->status, [
                        Transaction::STATUS_RESERVATION,
                        Transaction::STATUS_CONTRAT_SIGNE,
                        Transaction::STATUS_PAIEMENT,
                        Transaction::STATUS_VENDU,
                    ], true);

                    $inquiry = \App\Models\Inquiry::create([
                        'client_id' => $transaction->client_id,
                        'project_id' => $property->phase?->project_id,
                        'property_id' => $property->id,
                        'assigned_to' => $transaction->user_id,
                        'inquiry_type' => $inquiryType,
                        'status' => $isValidated ? 'converted' : 'in_progress',
                        'processed_at' => $isValidated ? now() : null,
                        'notes' => $transaction->notes,
                        'details' => [
                            'source' => 'crm_direct_transaction',
                            'commercial_validation' => [
                                'status' => $isValidated ? 'approved' : 'pending',
                                'decision' => $isValidated ? 'approved' : null,
                                'decision_label' => $isValidated ? 'Validée / Créée directement par le commercial' : 'En attente',
                                'validated_by' => $userId,
                                'validated_by_name' => auth()->user()?->name ?? 'Commercial',
                                'validated_at' => $isValidated ? now()->toIso8601String() : null,
                                'notes' => $transaction->notes,
                                'sale_price' => (float) $transaction->sale_price,
                                'reservation_amount' => (float) ($transaction->reservation_amount ?? 0),
                                'transaction_id' => $transaction->id,
                                'transaction_reference' => $transaction->reference,
                            ],
                        ],
                    ]);

                    if ($isValidated && method_exists($inquiry, 'recordActivity')) {
                        $inquiry->recordActivity(
                            'commercial_approved',
                            "Dossier créé directement depuis le CRM par " . (auth()->user()?->name ?? 'Commercial') . ". Transaction : {$transaction->reference}",
                            $userId
                        );
                    }

                    $transaction->updateQuietly(['inquiry_id' => $inquiry->id]);
                }

                return $transaction;
            });
        } catch (\InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['property_id' => $e->getMessage()]);
        }

        $risk = AuditLog::riskLevel(AuditLog::TRANSACTION_CREATED);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => AuditLog::TRANSACTION_CREATED,
            'description' => 'Création de la transaction : '.$transaction->reference,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => auth()->user()->name,
                'transaction_id' => $transaction->id,
                'reference' => $transaction->reference,
                'client_id' => $transaction->client_id,
                'property_id' => $transaction->property_id,
                'user_id' => $transaction->user_id,
                'appointment_id' => $transaction->appointment_id,
                'status' => $transaction->status,
                'sale_price' => $transaction->sale_price,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaction créée avec succès.');
    }

    /**
     * Détails de la transaction
     */
    public function show(Transaction $transaction)
    {
        $this->authorize('view', $transaction);

        $transaction->load([
            'client',
            'property.phase.project',
            'property.propertyType',
            'property.propertyStatus',
            'property.maquetteApiConnection',
            'user',
            'paymentMethod',
            'appointment.property',
            'creator',
            'documents',
            'internalNotes.user',
        ]);

        return view('transactions.show', compact('transaction'));
    }

    /**
     * Formulaire modification
     */
    public function edit(Transaction $transaction)
    {
        $this->authorize('update', $transaction);
        $user = auth()->user();

        $clients = $this->visibleClientsQuery($user)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $currentProperty = Property::forUser($user)->with('phase.project')->find($transaction->property_id);

        [$projects, $projectsData] = $this->getTransactionProjectsData($user, (int) $transaction->property_id);

        $properties = $projects->flatMap(fn ($prj) => $prj->phases->flatMap(fn ($phs) => $phs->properties));

        $users = $user->hasAnyRole([
            'Super Administrateur',
            'Administrateur',
        ])
            ? User::role('Commercial')->orderBy('name')->get()
            : collect([$user]);

        $appointments = $this->visibleAppointmentsQuery($user)
            ->where(function ($q) use ($transaction) {
                $q->where('client_id', $transaction->client_id);
                if ($transaction->appointment_id) {
                    $q->orWhere('id', $transaction->appointment_id);
                }
            })
            ->orderByDesc('appointment_date')
            ->get();

        $paymentMethods = PaymentMethod::where('status', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $selectedProjectId = $currentProperty?->phase?->project_id;
        $selectedPhaseId = $currentProperty?->phase_id;
        $selectedPropertyId = $transaction->property_id;

        return view('transactions.edit', compact(
            'transaction',
            'clients',
            'projects',
            'projectsData',
            'properties',
            'users',
            'appointments',
            'paymentMethods',
            'selectedProjectId',
            'selectedPhaseId',
            'selectedPropertyId'
        ));
    }

    /**
     * Mise à jour
     */
    public function update(TransactionRequest $request, Transaction $transaction)
    {
        $this->authorize('update', $transaction);

        $data = $request->validated();
        unset($data['project_id'], $data['phase_id']);

        $original = $transaction->getOriginal();
        $previousPropertyId = (int) $transaction->property_id;
        $previousStatus = (string) $transaction->status;
        $userId = auth()->id();
        $ipAddress = $request->ip();

        try {
            DB::transaction(function () use ($transaction, $data, $previousPropertyId, $previousStatus, $userId, $ipAddress) {
                $targetPropertyId = (int) $data['property_id'];
                $newStatus = (string) ($data['status'] ?? $transaction->status);

                // Si le bien est modifié, vérification atomique avec verrou
                if ((int) $transaction->property_id !== $targetPropertyId) {
                    $newProperty = Property::lockForUpdate()->with('propertyStatus')->findOrFail($targetPropertyId);

                    if ($newProperty->propertyStatus?->code !== 'available') {
                        throw new \InvalidArgumentException('Ce bien n’est plus disponible.');
                    }

                    $hasConflict = Transaction::where('property_id', $newProperty->id)
                        ->where('id', '!=', $transaction->id)
                        ->whereIn('status', [
                            Transaction::STATUS_RESERVATION,
                            Transaction::STATUS_CONTRAT_SIGNE,
                            Transaction::STATUS_PAIEMENT,
                            Transaction::STATUS_VENDU,
                        ])
                        ->lockForUpdate()
                        ->exists();

                    if ($hasConflict) {
                        throw new \InvalidArgumentException('Ce bien fait déjà l\'objet d\'une réservation ou transaction active.');
                    }
                } else {
                    Property::where('id', $targetPropertyId)->lockForUpdate()->first();

                    if (in_array($newStatus, [
                        Transaction::STATUS_RESERVATION,
                        Transaction::STATUS_CONTRAT_SIGNE,
                        Transaction::STATUS_PAIEMENT,
                        Transaction::STATUS_VENDU,
                    ], true)) {
                        $hasConflict = Transaction::where('property_id', $targetPropertyId)
                            ->where('id', '!=', $transaction->id)
                            ->whereIn('status', [
                                Transaction::STATUS_RESERVATION,
                                Transaction::STATUS_CONTRAT_SIGNE,
                                Transaction::STATUS_PAIEMENT,
                                Transaction::STATUS_VENDU,
                            ])
                            ->lockForUpdate()
                            ->exists();

                        if ($hasConflict) {
                            throw new \InvalidArgumentException('Ce bien fait déjà l\'objet d\'une réservation ou transaction active.');
                        }
                    }
                }

                $transaction->update($data);
                app(TransactionPropertyStatusSynchronizer::class)->synchronize(
                    $transaction,
                    $previousPropertyId,
                    $previousStatus,
                    $userId,
                    $ipAddress
                );

                // Synchroniser l'inquiry liée si elle existe
                if ($transaction->inquiry_id) {
                    $inq = \App\Models\Inquiry::find($transaction->inquiry_id);
                    if ($inq) {
                        $isValidated = in_array($transaction->status, [
                            Transaction::STATUS_RESERVATION,
                            Transaction::STATUS_CONTRAT_SIGNE,
                            Transaction::STATUS_PAIEMENT,
                            Transaction::STATUS_VENDU,
                        ], true);

                        $details = $inq->details ?? [];
                        $details['commercial_validation'] = array_merge($details['commercial_validation'] ?? [], [
                            'status' => $isValidated ? 'approved' : ($transaction->status === Transaction::STATUS_ANNULE ? 'rejected' : 'pending'),
                            'decision' => $isValidated ? 'approved' : ($transaction->status === Transaction::STATUS_ANNULE ? 'rejected' : null),
                            'decision_label' => $isValidated ? 'Validée' : ($transaction->status === Transaction::STATUS_ANNULE ? 'Annulée' : 'En attente'),
                            'validated_by' => $userId,
                            'validated_by_name' => auth()->user()?->name ?? 'Commercial',
                            'validated_at' => now()->toIso8601String(),
                            'notes' => $transaction->notes,
                            'sale_price' => (float) $transaction->sale_price,
                            'reservation_amount' => (float) ($transaction->reservation_amount ?? 0),
                            'transaction_id' => $transaction->id,
                            'transaction_reference' => $transaction->reference,
                        ]);

                        $inq->status = $isValidated ? 'converted' : ($transaction->status === Transaction::STATUS_ANNULE ? 'cancelled' : 'in_progress');
                        $inq->details = $details;
                        $inq->saveQuietly();
                    }
                }
            });
        } catch (\InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['property_id' => $e->getMessage()]);
        }

        $risk = AuditLog::riskLevel(AuditLog::TRANSACTION_UPDATED);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => AuditLog::TRANSACTION_UPDATED,
            'description' => 'Modification de la transaction : '.$transaction->reference,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'updated_by' => auth()->user()->name,
                'transaction_id' => $transaction->id,
                'reference' => $transaction->reference,
                'before' => [
                    'status' => $original['status'] ?? null,
                    'sale_price' => $original['sale_price'] ?? null,
                    'client_id' => $original['client_id'] ?? null,
                    'property_id' => $original['property_id'] ?? null,
                    'user_id' => $original['user_id'] ?? null,
                    'appointment_id' => $original['appointment_id'] ?? null,
                ],
                'after' => [
                    'status' => $transaction->status,
                    'sale_price' => $transaction->sale_price,
                    'client_id' => $transaction->client_id,
                    'property_id' => $transaction->property_id,
                    'user_id' => $transaction->user_id,
                    'appointment_id' => $transaction->appointment_id,
                ],
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaction modifiée avec succès.');
    }

    /**
     * Suppression
     */
    public function destroy(Transaction $transaction)
    {
        $this->authorize('delete', $transaction);

        $transactionId = $transaction->id;
        $reference = $transaction->reference;
        $previousPropertyId = (int) $transaction->property_id;
        $previousStatus = (string) $transaction->status;
        $userId = auth()->id();
        $ipAddress = request()->ip();

        DB::transaction(function () use ($transaction, $previousPropertyId, $previousStatus, $userId, $ipAddress) {
            $transaction->delete();
            app(TransactionPropertyStatusSynchronizer::class)->synchronize(
                $transaction,
                $previousPropertyId,
                $previousStatus,
                $userId,
                $ipAddress
            );
        });

        $risk = AuditLog::riskLevel(AuditLog::TRANSACTION_DELETED);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => AuditLog::TRANSACTION_DELETED,
            'description' => 'Suppression de la transaction : '.$reference,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => auth()->user()->name,
                'transaction_id' => $transactionId,
                'reference' => $reference,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaction supprimée avec succès.');
    }
}
