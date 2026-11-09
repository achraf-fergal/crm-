<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentMethodRequest;
use App\Http\Resources\PaymentMethodResource;
use App\Models\AuditLog;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class PaymentMethodController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:payment-methods.view', only: ['index', 'show']),
            new Middleware('permission:payment-methods.create', only: ['store']),
            new Middleware('permission:payment-methods.edit', only: ['update']),
            new Middleware('permission:payment-methods.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->search;

            $paymentMethods = PaymentMethod::when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%");
            })
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(10)
                ->withQueryString();

            return response()->json([
                'success' => true,
                'data' => PaymentMethodResource::collection($paymentMethods),
                'meta' => [
                    'current_page' => $paymentMethods->currentPage(),
                    'last_page' => $paymentMethods->lastPage(),
                    'per_page' => $paymentMethods->perPage(),
                    'total' => $paymentMethods->total(),
                ],
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la récupération des modes de paiement.',
            ], 500);
        }
    }

    public function store(PaymentMethodRequest $request): JsonResponse
    {
        try {
            $method = DB::transaction(function () use ($request) {
                $user = $request->user();

                $method = PaymentMethod::create($request->validated());

                $risk = AuditLog::riskLevel(AuditLog::PAYMENT_METHOD_CREATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::PAYMENT_METHOD_CREATED,
                    'description' => 'Création du mode de paiement : '.$method->name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $user->name,
                        'payment_method_id' => $method->id,
                        'name' => $method->name,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $method;
            });

            return response()->json([
                'success' => true,
                'message' => 'Mode de paiement ajouté avec succès.',
                'data' => new PaymentMethodResource($method),
            ], 201);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création du mode de paiement.',
            ], 500);
        }
    }

    public function show(PaymentMethod $payment_method): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new PaymentMethodResource($payment_method),
        ]);
    }

    public function update(PaymentMethodRequest $request, PaymentMethod $payment_method): JsonResponse
    {
        try {
            $method = DB::transaction(function () use ($request, $payment_method) {
                $user = $request->user();
                $original = $payment_method->getOriginal();

                $payment_method->update($request->validated());

                $risk = AuditLog::riskLevel(AuditLog::PAYMENT_METHOD_UPDATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::PAYMENT_METHOD_UPDATED,
                    'description' => 'Modification du mode de paiement : '.$payment_method->name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'updated_by' => $user->name,
                        'payment_method_id' => $payment_method->id,
                        'before' => [
                            'name' => $original['name'] ?? null,
                            'color' => $original['color'] ?? null,
                            'status' => $original['status'] ?? null,
                        ],
                        'after' => [
                            'name' => $payment_method->name,
                            'color' => $payment_method->color,
                            'status' => $payment_method->status,
                        ],
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $payment_method;
            });

            return response()->json([
                'success' => true,
                'message' => 'Mode de paiement modifié avec succès.',
                'data' => new PaymentMethodResource($method),
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification du mode de paiement.',
            ], 500);
        }
    }

    public function destroy(Request $request, PaymentMethod $payment_method): JsonResponse
    {
        try {
            if ($payment_method->transactions()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de supprimer ce mode de paiement car il est utilisé par des transactions.',
                ], 422);
            }

            DB::transaction(function () use ($request, $payment_method) {
                $user = $request->user();
                $name = $payment_method->name;
                $methodId = $payment_method->id;

                $payment_method->delete();

                $risk = AuditLog::riskLevel(AuditLog::PAYMENT_METHOD_DELETED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::PAYMENT_METHOD_DELETED,
                    'description' => 'Suppression du mode de paiement : '.$name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $user->name,
                        'payment_method_id' => $methodId,
                        'name' => $name,
                        'risk_label' => $risk['label'],
                    ],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Mode de paiement supprimé avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression du mode de paiement.',
            ], 500);
        }
    }
}
