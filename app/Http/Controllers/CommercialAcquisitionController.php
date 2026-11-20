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

        // Statistiques globales pour les compteurs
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
            return $inq->status === 'converted'
                || data_get($inq->details, 'commercial_validation.status') === 'approved';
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
            $query->where(function ($q) {
                $q->where('status', 'converted')
                    ->orWhere('details->commercial_validation->status', 'approved');
            });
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

        // Résolution de la transaction éligible pour chaque demande
        $eligibleStatuses = [
            Transaction::STATUS_RESERVATION,
            Transaction::STATUS_CONTRAT_SIGNE,
            Transaction::STATUS_PAIEMENT,
            Transaction::STATUS_VENDU,
        ];

        $hasInquiryCol = self::hasInquiryIdColumn();

        $inquiries->getCollection()->transform(function ($inq) use ($eligibleStatuses, $hasInquiryCol) {
            $tx = null;

            if ($hasInquiryCol) {
                $tx = Transaction::where('inquiry_id', $inq->id)
                    ->whereIn('status', $eligibleStatuses)
                    ->first();
            }

            if (! $tx && $inq->client_id && $inq->property_id) {
                $matchingTxs = Transaction::where('client_id', $inq->client_id)
                    ->where('property_id', $inq->property_id)
                    ->whereIn('status', $eligibleStatuses)
                    ->get();

                if ($matchingTxs->count() === 1) {
                    $tx = $matchingTxs->first();
                }
            }

            $inq->eligible_transaction = $tx;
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
        ]);
    }

    /**
     * Valider / Donner l'accord commercial pour une demande d'achat ou de réservation .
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

        $property = $inquiry->property;
        if (! $property) {
            return back()->with('error', 'Le bien associé à cette demande est introuvable.');
        }

        $salePrice = isset($validated['sale_price']) && is_numeric($validated['sale_price'])
            ? (float) $validated['sale_price']
            : (float) ($property->price ?? 0);

        $reservationAmount = isset($validated['reservation_amount']) && is_numeric($validated['reservation_amount'])
            ? (float) $validated['reservation_amount']
            : (float) (data_get($inquiry->details, 'reservation.amount') ?: 0);

        // Déterminer le statut initial de la transaction
        $targetStatus = $validated['transaction_status'] ?? (
            $inquiry->inquiry_type === 'reservation'
                ? Transaction::STATUS_RESERVATION
                : Transaction::STATUS_CONTRAT_SIGNE
        );

        $hasInquiryCol = self::hasInquiryIdColumn();

        $transaction = DB::transaction(function () use (
            $inquiry,
            $property,
            $user,
            $salePrice,
            $reservationAmount,
            $targetStatus,
            $hasInquiryCol,
            $validated,
            $request
        ) {
            // Résolution ou fiabilisation du client
            $client = $inquiry->client;

            if (! $client) {
                $customer = data_get($inquiry->details, 'customer') ?: data_get($inquiry->details, 'requester');
                $userAccount = User::find(data_get($inquiry->details, 'account.user_id'));

                $client = Client::create([
                    'first_name' => $customer['first_name'] ?? 'Client',
                    'last_name' => $customer['last_name'] ?? $inquiry->reference,
                    'phone' => $customer['phone'] ?? '',
                    'email' => $customer['email'] ?? $userAccount?->email,
                    'city' => $customer['city'] ?? null,
                    'address' => $customer['address'] ?? null,
                    'status' => 'client',
                    'assigned_to' => $inquiry->assigned_to ?: $user->id,
                    'created_by' => $user->id,
                    'source' => 'Maquette',
                ]);

                if ($userAccount) {
                    $client->user()->associate($userAccount);
                    $client->save();
                }

                $inquiry->client_id = $client->id;
            } else {
                // Promouvoir le prospect en client
                if ($client->status === 'prospect') {
                    $client->update(['status' => 'client']);
                }
            }

            // Vérifier s'il existe déjà une transaction éligible
            $existingTx = null;
            if ($hasInquiryCol) {
                $existingTx = Transaction::where('inquiry_id', $inquiry->id)->first();
            }

            if (! $existingTx && $client->id && $property->id) {
                $existingTx = Transaction::where('client_id', $client->id)
                    ->where('property_id', $property->id)
                    ->whereIn('status', [
                        Transaction::STATUS_RESERVATION,
                        Transaction::STATUS_CONTRAT_SIGNE,
                        Transaction::STATUS_PAIEMENT,
                        Transaction::STATUS_VENDU,
                    ])
                    ->first();
            }

            if ($existingTx) {
                $tx = $existingTx;
                // Mettre à jour si nécessaire
                $tx->sale_price = $salePrice;
                if ($reservationAmount > 0) {
                    $tx->reservation_amount = $reservationAmount;
                }
                if (! empty($validated['notes'])) {
                    $tx->notes = trim($tx->notes . "\nValidation: " . $validated['notes']);
                }
                $tx->save();
            } else {
                $txData = [
                    'client_id' => $client->id,
                    'property_id' => $property->id,
                    'user_id' => $inquiry->assigned_to ?: $user->id,
                    'created_by' => $user->id,
                    'status' => $targetStatus,
                    'sale_price' => $salePrice,
                    'reservation_amount' => $reservationAmount > 0 ? $reservationAmount : null,
                    'notes' => $validated['notes'] ?? null,
                ];

                if ($targetStatus === Transaction::STATUS_CONTRAT_SIGNE) {
                    $txData['contract_signed_at'] = now();
                }

                if ($hasInquiryCol) {
                    $txData['inquiry_id'] = $inquiry->id;
                }

                $tx = Transaction::create($txData);
            }

            // S'assurer que le bien est au statut réservé et synchroniser avec la maquette
            $reservedStatus = PropertyStatus::where('code', 'reserved')->first();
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

            // Mettre à jour l'Inquiry avec les métadonnées de validation
            $details = $inquiry->details ?? [];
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

            $inquiry->status = 'converted';
            $inquiry->processed_at = now();
            $inquiry->details = $details;
            if (! $inquiry->assigned_to) {
                $inquiry->assigned_to = $user->id;
            }
            $inquiry->save();

            // Enregistrer l'activité
            $inquiry->recordActivity(
                'commercial_approved',
                "Demande validée commercialement  par {$user->name}. Transaction : {$tx->reference}",
                $user->id
            );

            // Journaliser dans AuditLog
            $risk = AuditLog::riskLevel(AuditLog::INQUIRY_UPDATED);
            AuditLog::create([
                'user_id' => $user->id,
                'action' => AuditLog::INQUIRY_UPDATED,
                'description' => "Validation commerciale de la demande {$inquiry->reference} (Transaction {$tx->reference})",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'risk_score' => $risk['score'],
                'details' => [
                    'inquiry_id' => $inquiry->id,
                    'inquiry_reference' => $inquiry->reference,
                    'decision' => 'approved',
                    'transaction_id' => $tx->id,
                    'transaction_reference' => $tx->reference,
                    'validated_by' => $user->name,
                ],
            ]);

            return $tx;
        });

        return back()->with(
            'success',
            "La demande {$inquiry->reference} a été validée avec succès . La transaction {$transaction->reference} est activée et le projet de contrat est désormais disponible pour le client."
        );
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

        $property = $inquiry->property;
        $release = $request->boolean('release_property', true);

        DB::transaction(function () use ($inquiry, $property, $user, $validated, $release, $request) {
            $details = $inquiry->details ?? [];
            $details['commercial_validation'] = [
                'status' => 'rejected',
                'decision' => 'rejected',
                'decision_label' => 'Refusée (غير موافق)',
                'rejected_by' => $user->id,
                'rejected_by_name' => $user->name,
                'rejected_at' => now()->toIso8601String(),
                'reason' => $validated['rejection_reason'],
            ];

            $inquiry->status = 'cancelled';
            $inquiry->cancellation_reason = $validated['rejection_reason'];
            $inquiry->processed_at = now();
            $inquiry->details = $details;
            $inquiry->save();

            $inquiry->recordActivity(
                'commercial_rejected',
                "Demande refusée (غير موافق) par {$user->name}. Motif : {$validated['rejection_reason']}",
                $user->id
            );

            // Libérer l'appartement si demandé et si aucune autre transaction active n'existe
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

            // Journaliser dans AuditLog
            $risk = AuditLog::riskLevel(AuditLog::INQUIRY_UPDATED);
            AuditLog::create([
                'user_id' => $user->id,
                'action' => AuditLog::INQUIRY_UPDATED,
                'description' => "Refus commercial de la demande {$inquiry->reference}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'risk_score' => $risk['score'],
                'details' => [
                    'inquiry_id' => $inquiry->id,
                    'inquiry_reference' => $inquiry->reference,
                    'decision' => 'rejected',
                    'reason' => $validated['rejection_reason'],
                    'rejected_by' => $user->name,
                    'property_released' => $release,
                ],
            ]);
        });

        return back()->with(
            'success',
            "La demande {$inquiry->reference} a été refusée (غير موافق). Le motif a été consigné et l'appartement a été libéré sur la maquette."
        );
    }
}
