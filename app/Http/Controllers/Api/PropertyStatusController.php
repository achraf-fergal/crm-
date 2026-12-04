<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PropertyStatusRequest;
use App\Http\Resources\PropertyStatusResource;
use App\Models\AuditLog;
use App\Models\PropertyStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class PropertyStatusController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:property-statuses.view', only: ['index', 'show']),
            new Middleware('permission:property-statuses.create', only: ['store']),
            new Middleware('permission:property-statuses.edit', only: ['update']),
            new Middleware('permission:property-statuses.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->search;

            $propertyStatuses = PropertyStatus::when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            })
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(10)
                ->withQueryString();

            return response()->json([
                'success' => true,
                'data' => PropertyStatusResource::collection($propertyStatuses),
                'meta' => [
                    'current_page' => $propertyStatuses->currentPage(),
                    'last_page' => $propertyStatuses->lastPage(),
                    'per_page' => $propertyStatuses->perPage(),
                    'total' => $propertyStatuses->total(),
                ],
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la récupération des statuts de bien.',
            ], 500);
        }
    }

    public function store(PropertyStatusRequest $request): JsonResponse
    {
        try {
            $status = DB::transaction(function () use ($request) {
                $user = $request->user();
                $data = $request->validated();

                $status = PropertyStatus::create($data);

                if ($status->is_default) {
                    PropertyStatus::where('id', '!=', $status->id)->update(['is_default' => false]);
                }

                $risk = AuditLog::riskLevel(AuditLog::PROPERTY_STATUS_CREATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::PROPERTY_STATUS_CREATED,
                    'description' => 'Création du statut de bien : '.$status->name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $user->name,
                        'property_status_id' => $status->id,
                        'name' => $status->name,
                        'code' => $status->code,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $status;
            });

            return response()->json([
                'success' => true,
                'message' => 'Statut de bien ajouté avec succès.',
                'data' => new PropertyStatusResource($status),
            ], 201);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création du statut de bien.',
            ], 500);
        }
    }

    public function show(PropertyStatus $property_status): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new PropertyStatusResource($property_status),
        ]);
    }

    public function update(PropertyStatusRequest $request, PropertyStatus $property_status): JsonResponse
    {
        try {
            $status = DB::transaction(function () use ($request, $property_status) {
                $user = $request->user();
                $original = $property_status->getOriginal();

                $data = $request->validated();
                unset($data['code']);

                $property_status->update($data);

                if ($property_status->is_default) {
                    PropertyStatus::where('id', '!=', $property_status->id)->update(['is_default' => false]);
                }

                $risk = AuditLog::riskLevel(AuditLog::PROPERTY_STATUS_UPDATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::PROPERTY_STATUS_UPDATED,
                    'description' => 'Modification du statut de bien : '.$property_status->name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'updated_by' => $user->name,
                        'property_status_id' => $property_status->id,
                        'before' => [
                            'name' => $original['name'] ?? null,
                            'color' => $original['color'] ?? null,
                            'is_default' => $original['is_default'] ?? null,
                            'active' => $original['active'] ?? null,
                        ],
                        'after' => [
                            'name' => $property_status->name,
                            'color' => $property_status->color,
                            'is_default' => $property_status->is_default,
                            'active' => $property_status->active,
                        ],
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $property_status;
            });

            return response()->json([
                'success' => true,
                'message' => 'Statut de bien modifié avec succès.',
                'data' => new PropertyStatusResource($status),
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification du statut de bien.',
            ], 500);
        }
    }

    public function destroy(Request $request, PropertyStatus $property_status): JsonResponse
    {
        try {
            if ($property_status->properties()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de supprimer ce statut car il est utilisé par des biens.',
                ], 422);
            }

            if ($property_status->is_default) {
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de supprimer le statut par défaut.',
                ], 422);
            }

            DB::transaction(function () use ($request, $property_status) {
                $user = $request->user();
                $name = $property_status->name;
                $statusId = $property_status->id;

                $property_status->delete();

                $risk = AuditLog::riskLevel(AuditLog::PROPERTY_STATUS_DELETED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::PROPERTY_STATUS_DELETED,
                    'description' => 'Suppression du statut de bien : '.$name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $user->name,
                        'property_status_id' => $statusId,
                        'name' => $name,
                        'risk_label' => $risk['label'],
                    ],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Statut de bien supprimé avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression du statut de bien.',
            ], 500);
        }
    }
}
