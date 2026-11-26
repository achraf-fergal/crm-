<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\AuditLog;
use App\Models\Transaction;
use App\Services\TransactionPropertyStatusSynchronizer;
use Illuminate\Http\JsonResponse;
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
            new Middleware('permission:transactions.create', only: ['store']),
            new Middleware('permission:transactions.edit', only: ['update']),
            new Middleware('permission:transactions.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des transactions.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

        $search = $request->search;
        $status = $request->status;
        $clientId = $request->client_id;
        $propertyId = $request->property_id;

        $transactions = Transaction::query()
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->where(function ($scope) use ($user) {
                    $scope->where('user_id', $user->id)
                        ->orWhere('created_by', $user->id);
                });
            })
            ->with([
                'client',
                'property',
                'user',
                'appointment',
            ])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('client', function ($clientQuery) use ($search) {
                            $clientQuery->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('property', function ($propQuery) use ($search) {
                            $propQuery->where('reference', 'like', "%{$search}%")
                                ->orWhere('title', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($clientId, function ($query) use ($clientId) {
                $query->where('client_id', $clientId);
            })
            ->when($propertyId, function ($query) use ($propertyId) {
                $query->where('property_id', $propertyId);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'data' => TransactionResource::collection($transactions),
            'meta' => [
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage(),
                'per_page' => $transactions->perPage(),
                'total' => $transactions->total(),
            ],
        ]);
    }

    /**
     * Créer une transaction.
     */
    public function store(TransactionRequest $request): JsonResponse
    {
        try {
            $transaction = DB::transaction(function () use ($request) {
                $user = $request->user();

                $data = $request->validated();
                $data['created_by'] = $user->id;

                $transaction = Transaction::create($data);
                app(TransactionPropertyStatusSynchronizer::class)->synchronize(
                    $transaction,
                    null,
                    null,
                    $user->id,
                    $request->ip()
                );

                $risk = AuditLog::riskLevel(AuditLog::TRANSACTION_CREATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::TRANSACTION_CREATED,
                    'description' => 'Création de la transaction : '.$transaction->reference,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $user->name,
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

                return $transaction;
            });

            return response()->json([
                'success' => true,
                'message' => 'Transaction créée avec succès.',
                'data' => new TransactionResource(
                    $transaction->load(['client', 'property', 'user', 'appointment'])
                ),
            ], 201);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création de la transaction.',
            ], 500);
        }
    }

    /**
     * Afficher une transaction.
     */
    public function show(Transaction $transaction): JsonResponse
    {
        $this->authorize('view', $transaction);

        $transaction->load([
            'client',
            'property',
            'user',
            'appointment',
            'creator:id,name,email',
        ]);

        return response()->json([
            'success' => true,
            'data' => new TransactionResource($transaction),
        ]);
    }

    /**
     * Modifier une transaction.
     */
    public function update(TransactionRequest $request, Transaction $transaction): JsonResponse
    {
        $this->authorize('update', $transaction);

        try {
            $transaction = DB::transaction(function () use ($request, $transaction) {
                $user = $request->user();
                $original = $transaction->getOriginal();
                $previousPropertyId = (int) $transaction->property_id;
                $previousStatus = (string) $transaction->status;

                $validated = $request->validated();
                $newPropertyId = isset($validated['property_id']) ? (int) $validated['property_id'] : $previousPropertyId;
                $newStatus = (string) ($validated['status'] ?? $transaction->status);

                if ($newPropertyId) {
                    \App\Models\Property::where('id', $newPropertyId)->lockForUpdate()->first();

                    if (in_array($newStatus, ['active', 'reserved', 'compromis', 'acte', 'paid', 'complete'], true)) {
                        $activeConflict = Transaction::where('property_id', $newPropertyId)
                            ->where('id', '!=', $transaction->id)
                            ->whereIn('status', ['active', 'reserved', 'compromis', 'acte', 'paid', 'complete'])
                            ->exists();

                        if ($activeConflict) {
                            throw new \InvalidArgumentException('Ce bien fait déjà l’objet d’une transaction active.');
                        }
                    }
                }

                $transaction->update($validated);
                app(TransactionPropertyStatusSynchronizer::class)->synchronize(
                    $transaction,
                    $previousPropertyId,
                    $previousStatus,
                    $user->id,
                    $request->ip()
                );

                $risk = AuditLog::riskLevel(AuditLog::TRANSACTION_UPDATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::TRANSACTION_UPDATED,
                    'description' => 'Modification de la transaction : '.$transaction->reference,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'updated_by' => $user->name,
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

                return $transaction;
            });

            return response()->json([
                'success' => true,
                'message' => 'Transaction modifiée avec succès.',
                'data' => new TransactionResource(
                    $transaction->load(['client', 'property', 'user', 'appointment'])
                ),
            ]);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification de la transaction.',
            ], 500);
        }
    }

    /**
     * Supprimer une transaction.
     */
    public function destroy(Request $request, Transaction $transaction): JsonResponse
    {
        $this->authorize('delete', $transaction);

        try {
            DB::transaction(function () use ($request, $transaction) {
                $user = $request->user();
                $transactionId = $transaction->id;
                $reference = $transaction->reference;
                $previousPropertyId = (int) $transaction->property_id;
                $previousStatus = (string) $transaction->status;

                $transaction->delete();
                app(TransactionPropertyStatusSynchronizer::class)->synchronize(
                    $transaction,
                    $previousPropertyId,
                    $previousStatus,
                    $user->id,
                    $request->ip()
                );

                $risk = AuditLog::riskLevel(AuditLog::TRANSACTION_DELETED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::TRANSACTION_DELETED,
                    'description' => 'Suppression de la transaction : '.$reference,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $user->name,
                        'transaction_id' => $transactionId,
                        'reference' => $reference,
                        'risk_label' => $risk['label'],
                    ],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Transaction supprimée avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression de la transaction.',
            ], 500);
        }
    }
}
