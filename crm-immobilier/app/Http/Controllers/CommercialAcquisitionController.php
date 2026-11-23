<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\Transaction;
use App\Models\User;
use App\Services\PropertyStatusSyncManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CommercialAcquisitionController extends Controller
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

    /**
     * Page principale : Liste des demandes d'achat et de réservation pour validation commerciale.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless(
            $user->hasAnyRole(['Commercial', 'Administrateur', 'Super Administrateur'])
            || $user->can('inquiries.view'),
            403,
            'Accès réservé à l’équipe commerciale et aux administrateurs.'
        );

        $tab = $request->query('tab', 'pending');
        $type = $request->query('type', 'all');
        $search = trim((string) $request->query('search', ''));

        // Requête de base pour les acquisitions (achats et réservations)
        $baseQuery = Inquiry::query()
            ->whereIn('inquiry_type', ['purchase', 'reservation']);

        // Restrictions pour les commerciaux non-admins
        if (! $user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            $baseQuery->where(function ($q) use ($user) {
                $q->where('assigned_to', $user->id)
                    ->orWhereNull('assigned_to')
                    ->orWhereHas('project.agents', function ($agentQ) use ($user) {
                        $agentQ->where('users.id', $user->id);
                    });
            });
        }

        // Statistiques globales pour les compteurs basées strictement sur la validation commerciale de chaque demande
        $allAcquisitions = (clone $baseQuery)->get();
        $totalCount = $allAcquisitions->count();
        $purchaseTotalCount = $allAcquisitions->where('inquiry_type', 'purchase')->count();
        $reservationTotalCount = $allAcquisitions->where('inquiry_type', 'reservation')->count();

        $pendingCount = $allAcquisitions->filter(function ($inq) {
            $status = $inq->status;
            $validation = data_get($inq->details, 'commercial_validation.status');
            return in_array($status, ['new', 'assigned', 'in_progress'], true)
                && $validation !== 'approved'
                && $validation !== 'rejected';
        })->count();

        $approvedCount = $allAcquisitions->filter(function ($inq) {
            return data_get($inq->details, 'commercial_validation.status') === 'approved';
        })->count();

        $rejectedCount = $allAcquisitions->filter(function ($inq) {
            return $inq->status === 'cancelled'
                || data_get($inq->details, 'commercial_validation.status') === 'rejected';
        })->count();

        // Application du filtre par onglet
        $query = clone $baseQuery;

        if ($tab === 'pending') {
            $query->whereIn('status', ['new', 'assigned', 'in_progress'])
                ->where(function ($q) {
                    $q->whereNull('details->commercial_validation->status')
                        ->orWhere('details->commercial_validation->status', 'pending');
                });
        } elseif ($tab === 'approved') {
            $query->where('details->commercial_validation->status', 'approved');
        } elseif ($tab === 'rejected') {
            $query->where(function ($q) {
                $q->where('status', 'cancelled')
                    ->orWhere('details->commercial_validation->status', 'rejected');
            });
        }

        // Filtre par type d'acquisition
        if (in_array($type, ['purchase', 'reservation'], true)) {
            $query->where('inquiry_type', $type);
        }

        // Recherche textuelle
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($clientQ) use ($search) {
                        $clientQ->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('property', function ($propQ) use ($search) {
                        $propQ->where('reference', 'like', "%{$search}%")
                            ->orWhere('title', 'like', "%{$search}%");
                    })
                    ->orWhere('details->customer->first_name', 'like', "%{$search}%")
                    ->orWhere('details->customer->last_name', 'like', "%{$search}%")
                    ->orWhere('details->customer->phone', 'like', "%{$search}%")
                    ->orWhere('details->customer->email', 'like', "%{$search}%");
            });
        }

        $inquiries = $query->with([
            'client',
            'property.phase.project',
            'property.propertyStatus',
            'property.coverImage',
            'assignedTo',
        ])
        ->latest()
        ->paginate(15)
        ->withQueryString();

        // Statuts éligibles pour une transaction liée
        $eligibleStatuses = [
            Transaction::STATUS_RESERVATION,
            Transaction::STATUS_CONTRAT_SIGNE,
            Transaction::STATUS_PAIEMENT,
            Transaction::STATUS_VENDU,
        ];

        $hasInquiryCol = self::hasInquiryIdColumn();
        $transactionsByInquiry = collect();

        // Isolation stricte : Seule la relation exacte inquiry_id est autorisée
        // Tout repli dangereux (client_id + property_id) est formellement supprimé.
        if ($hasInquiryCol) {
            $pageInquiryIds = $inquiries->getCollection()->pluck('id')->filter()->all();
            if (! empty($pageInquiryIds)) {
                $transactionsByInquiry = Transaction::whereIn('inquiry_id', $pageInquiryIds)
                    ->whereIn('status', $eligibleStatuses)
                    ->get()
                    ->keyBy('inquiry_id');
            }
        }

        $inquiries->getCollection()->transform(function ($inq) use ($transactionsByInquiry, $hasInquiryCol) {
            $inq->eligible_transaction = $hasInquiryCol ? $transactionsByInquiry->get($inq->id) : null;
            return $inq;
        });

        return view('commercial.acquisitions.index', [
            'user' => $user,
            'inquiries' => $inquiries,
            'tab' => $tab,
            'type' => $type,
            'search' => $search,
            'totalCount' => $totalCount,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'rejectedCount' => $rejectedCount,
            'purchaseTotalCount' => $purchaseTotalCount,
            'reservationTotalCount' => $reservationTotalCount,
            'missingInquiryIdColumn' => ! $hasInquiryCol,
        ]);
    }

    /**
     * Valider / Donner l'accord commercial pour une demande d'achat ou de réservation.
     */
    public function approve(Request $request, Inquiry $inquiry): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless(
            $user->hasAnyRole(['Commercial', 'Administrateur', 'Super Administrateur'])
            || $user->can('inquiries.edit'),
            403,
            'Action non autorisée.'
        );

        abort_unless(
            in_array($inquiry->inquiry_type, ['purchase', 'reservation'], true),
            400,
            'Seules les demandes d’achat et de réservation font l’objet d’une validation commerciale.'
        );

        $validated = $request->validate([
            'sale_price' => ['nullable', 'numeric', 'min:0'],
            'reservation_amount' => ['nullable', 'numeric', 'min:0'],
            'transaction_status' => ['nullable', 'string', 'in:reservation,contrat_signe'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $hasInquiryCol = self::hasInquiryIdColumn();

        return DB::transaction(function () use (
            $inquiry,
            $user,
            $validated,
            $hasInquiryCol,
            $request
        ) {
            // Step A — Atomic locking
            /** @var Inquiry|null $lockedInquiry */
            $lockedInquiry = Inquiry::lockForUpdate()->find($inquiry->id);
            abort_unless($lockedInquiry, 404, 'Demande introuvable.');

            /** @var Property|null $property */
            $property = $lockedInquiry->property_id
                ? Property::lockForUpdate()->find($lockedInquiry->property_id)
                : null;

            if (! $property) {
                return back()->with('error', 'Le bien associé à cette demande est introuvable.');
            }

            // Step B — Verify the selected Inquiry
            if (! in_array($lockedInquiry->inquiry_type, ['purchase', 'reservation'], true)) {
                return back()->with('error', 'Seules les demandes d’achat et de réservation font l’objet d’une validation commerciale.');
            }

            $currentValidation = data_get($lockedInquiry->details, 'commercial_validation');
            $valStatus = is_array($currentValidation) ? ($currentValidation['status'] ?? null) : null;

            if ($lockedInquiry->status === 'cancelled' || $valStatus === 'rejected') {
                return back()->with('error', 'Cette demande a été annulée ou refusée et ne peut plus être validée.');
            }

            $existingTxForInquiry = null;
            if ($hasInquiryCol) {
                $existingTxForInquiry = Transaction::where('inquiry_id', $lockedInquiry->id)->first();
            }

            // Cas d'idempotence : demande déjà validée avec sa transaction exacte
            if ($valStatus === 'approved') {
                if ($existingTxForInquiry) {
                    return back()->with(
                        'success',
                        "Cette demande a déjà été validée. Transaction active : {$existingTxForInquiry->reference}."
                    );
                }
                return back()->with('error', 'Incohérence : cette demande est marquée comme validée mais sa transaction liée est introuvable.');
            }

            // Cas d'incohérence : demande en attente mais transaction déjà liée existante
            if ($existingTxForInquiry) {
                return back()->with(
                    'error',
                    "Incohérence détectée : une transaction ({$existingTxForInquiry->reference}) est déjà liée à cette demande en attente. Réconciliation requise."
                );
            }

            // Step C — Prevent conflicting property approvals
            // Vérifier si une autre transaction active existe déjà sur ce bien pour une AUTRE demande ou un autre dossier
            $activeTxQuery = Transaction::where('property_id', $property->id)
                ->whereIn('status', [
                    Transaction::STATUS_RESERVATION,
                    Transaction::STATUS_CONTRAT_SIGNE,
                    Transaction::STATUS_PAIEMENT,
                    Transaction::STATUS_VENDU,
                ]);

            if ($hasInquiryCol) {
                $activeTxQuery->where(function ($q) use ($lockedInquiry) {
                    $q->whereNull('inquiry_id')
                      ->orWhere('inquiry_id', '!=', $lockedInquiry->id);
                });
            }

            $conflictingTx = $activeTxQuery->first();
            if ($conflictingTx) {
                return back()->with(
                    'error',
                    "Cet appartement ({$property->reference}) fait déjà l'objet d'une opération commerciale active (Transaction : {$conflictingTx->reference}). L'accord ne peut être donné tant que le bien n'est pas disponible."
                );
            }

            // Step D — Create a transaction exclusively for this Inquiry
            $salePrice = isset($validated['sale_price']) && is_numeric($validated['sale_price'])
                ? (float) $validated['sale_price']
                : (float) ($property->price ?? 0);

            $reservationAmount = isset($validated['reservation_amount']) && is_numeric($validated['reservation_amount'])
                ? (float) $validated['reservation_amount']
                : (float) (data_get($lockedInquiry->details, 'reservation.amount') ?: 0);

            // Règle cycle de vie : l'approbation commerciale est une réservation / accord préalable.
            // On ne fabrique jamais une fausse date de signature contrat_signed_at = now().
            // Statut par défaut : STATUS_RESERVATION
            $targetStatus = ! empty($validated['transaction_status']) && $validated['transaction_status'] === Transaction::STATUS_CONTRAT_SIGNE
                ? Transaction::STATUS_CONTRAT_SIGNE
                : Transaction::STATUS_RESERVATION;

            // Résolution ou fiabilisation du client
            $client = $lockedInquiry->client;
            if (! $client) {
                $customer = data_get($lockedInquiry->details, 'customer') ?: data_get($lockedInquiry->details, 'requester');
                $userAccount = User::find(data_get($lockedInquiry->details, 'account.user_id'));

                $client = Client::create([
                    'first_name' => $customer['first_name'] ?? 'Client',
                    'last_name' => $customer['last_name'] ?? $lockedInquiry->reference,
                    'phone' => $customer['phone'] ?? '',
                    'email' => $customer['email'] ?? $userAccount?->email,
                    'city' => $customer['city'] ?? null,
                    'address' => $customer['address'] ?? null,
                    'status' => 'client',
                    'assigned_to' => $lockedInquiry->assigned_to ?: $user->id,
                    'created_by' => $user->id,
                    'source' => 'Maquette',
                ]);

                if ($userAccount) {
                    $client->user()->associate($userAccount);
                    $client->save();
                }

                $lockedInquiry->client_id = $client->id;
            } else {
                if ($client->status === 'prospect') {
                    $client->update(['status' => 'client']);
                }
            }

            // Création exclusive d'une nouvelle transaction sans aucun écrasement ni réutilisation
            $txData = [
                'client_id' => $client->id,
                'property_id' => $property->id,
                'user_id' => $lockedInquiry->assigned_to ?: $user->id,
                'created_by' => $user->id,
                'status' => $targetStatus,
                'sale_price' => $salePrice,
                'reservation_amount' => $reservationAmount > 0 ? $reservationAmount : null,
                'notes' => $validated['notes'] ?? null,
            ];

            if ($hasInquiryCol) {
                $txData['inquiry_id'] = $lockedInquiry->id;
            }

            $tx = Transaction::create($txData);

            // S'assurer que le bien est au statut réservé et synchroniser avec la maquette
            // Reservation inquiries remain visible; only an approved purchase hides the property.
            $reservedStatus = $lockedInquiry->inquiry_type === 'purchase'
                ? PropertyStatus::where('code', 'reserved')->first()
                : null;
            if ($reservedStatus && (int) $property->property_status_id !== (int) $reservedStatus->id) {
                $oldStatus = $property->propertyStatus;
                $property->update(['property_status_id' => $reservedStatus->id]);

                $sync = app(PropertyStatusSyncManager::class)->record(
                    $property,
                    $oldStatus,
                    $reservedStatus,
                    $user->id,
                    $request->ip()
                );
                app(PropertyStatusSyncManager::class)->dispatch($sync);
            }

            // Step E — Update only the selected Inquiry
            $details = $lockedInquiry->details ?? [];
            $details['commercial_validation'] = [
                'status' => 'approved',
                'decision' => 'approved',
                'decision_label' => 'Validée / Accord donné ',
                'validated_by' => $user->id,
                'validated_by_name' => $user->name,
                'validated_at' => now()->toIso8601String(),
                'notes' => $validated['notes'] ?? null,
                'sale_price' => $salePrice,
                'reservation_amount' => $reservationAmount,
                'transaction_id' => $tx->id,
                'transaction_reference' => $tx->reference,
            ];

            $lockedInquiry->status = 'converted';
            $lockedInquiry->processed_at = now();
            $lockedInquiry->details = $details;
            if (! $lockedInquiry->assigned_to) {
                $lockedInquiry->assigned_to = $user->id;
            }
            $lockedInquiry->save();

            // Enregistrer l'activité pour cette seule demande
            $lockedInquiry->recordActivity(
                'commercial_approved',
                "Demande validée commercialement  par {$user->name}. Transaction : {$tx->reference}",
                $user->id
            );

            // Journaliser dans AuditLog pour cette seule demande
            $risk = AuditLog::riskLevel(AuditLog::INQUIRY_UPDATED);
            AuditLog::create([
                'user_id' => $user->id,
                'action' => AuditLog::INQUIRY_UPDATED,
                'description' => "Validation commerciale de la demande {$lockedInquiry->reference} (Transaction {$tx->reference})",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'risk_score' => $risk['score'],
                'details' => [
                    'inquiry_id' => $lockedInquiry->id,
                    'inquiry_reference' => $lockedInquiry->reference,
                    'decision' => 'approved',
                    'transaction_id' => $tx->id,
                    'transaction_reference' => $tx->reference,
                    'validated_by' => $user->name,
                ],
            ]);

            return back()->with(
                'success',
                "La demande {$lockedInquiry->reference} a été validée avec succès . La transaction {$tx->reference} est activée et le projet de contrat est désormais disponible pour le client."
            );
        });
    }

    /**
     * Refuser / Rejeter la demande d'acquisition (غير موافق / رفض).
     */
    public function reject(Request $request, Inquiry $inquiry): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless(
            $user->hasAnyRole(['Commercial', 'Administrateur', 'Super Administrateur'])
            || $user->can('inquiries.edit'),
            403,
            'Action non autorisée.'
        );

        abort_unless(
            in_array($inquiry->inquiry_type, ['purchase', 'reservation'], true),
            400,
            'Seules les demandes d’achat et de réservation font l’objet d’une validation commerciale.'
        );

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
            'release_property' => ['nullable'],
        ]);

        $release = $request->boolean('release_property', true);

        return DB::transaction(function () use ($inquiry, $user, $validated, $release, $request) {
            // Verrouiller la demande sélectionnée
            /** @var Inquiry|null $lockedInquiry */
            $lockedInquiry = Inquiry::lockForUpdate()->find($inquiry->id);
            abort_unless($lockedInquiry, 404, 'Demande introuvable.');

            /** @var Property|null $property */
            $property = $lockedInquiry->property_id
                ? Property::lockForUpdate()->find($lockedInquiry->property_id)
                : null;

            $details = $lockedInquiry->details ?? [];
            $details['commercial_validation'] = [
                'status' => 'rejected',
                'decision' => 'rejected',
                'decision_label' => 'Refusée ',
                'rejected_by' => $user->id,
                'rejected_by_name' => $user->name,
                'rejected_at' => now()->toIso8601String(),
                'reason' => $validated['rejection_reason'],
            ];

            $lockedInquiry->status = 'cancelled';
            $lockedInquiry->cancellation_reason = $validated['rejection_reason'];
            $lockedInquiry->processed_at = now();
            $lockedInquiry->details = $details;
            $lockedInquiry->save();

            $lockedInquiry->recordActivity(
                'commercial_rejected',
                "Demande refusée  par {$user->name}. Motif : {$validated['rejection_reason']}",
                $user->id
            );

            // Libérer l'appartement si demandé et si AUCUNE AUTRE transaction active n'existe sur ce bien
            if ($release && $property) {
                $otherActiveTxs = Transaction::where('property_id', $property->id)
                    ->whereIn('status', [
                        Transaction::STATUS_RESERVATION,
                        Transaction::STATUS_CONTRAT_SIGNE,
                        Transaction::STATUS_PAIEMENT,
                        Transaction::STATUS_VENDU,
                    ])
                    ->exists();

                if (! $otherActiveTxs) {
                    $availableStatus = PropertyStatus::where('code', 'available')->first();
                    if ($availableStatus && (int) $property->property_status_id !== (int) $availableStatus->id) {
                        $oldStatus = $property->propertyStatus;
                        $property->update(['property_status_id' => $availableStatus->id]);

                        $sync = app(PropertyStatusSyncManager::class)->record(
                            $property,
                            $oldStatus,
                            $availableStatus,
                            $user->id,
                            $request->ip()
                        );
                        app(PropertyStatusSyncManager::class)->dispatch($sync);
                    }
                }
            }

            // Journaliser dans AuditLog pour cette seule demande
            $risk = AuditLog::riskLevel(AuditLog::INQUIRY_UPDATED);
            AuditLog::create([
                'user_id' => $user->id,
                'action' => AuditLog::INQUIRY_UPDATED,
                'description' => "Refus commercial de la demande {$lockedInquiry->reference}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'risk_score' => $risk['score'],
                'details' => [
                    'inquiry_id' => $lockedInquiry->id,
                    'inquiry_reference' => $lockedInquiry->reference,
                    'decision' => 'rejected',
                    'reason' => $validated['rejection_reason'],
                    'rejected_by' => $user->name,
                    'property_released' => $release,
                ],
            ]);

            return back()->with(
                'success',
                "La demande {$lockedInquiry->reference} a été refusée . Le motif a été consigné."
            );
        });
    }
}
