<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClientSourceRequest;
use App\Http\Resources\ClientSourceResource;
use App\Models\AuditLog;
use App\Models\ClientSource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class ClientSourceController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:client-sources.view', only: ['index', 'show']),
            new Middleware('permission:client-sources.create', only: ['store']),
            new Middleware('permission:client-sources.edit', only: ['update']),
            new Middleware('permission:client-sources.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->search;

            $clientSources = ClientSource::when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%");
            })
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(10)
                ->withQueryString();

            return response()->json([
                'success' => true,
                'data' => ClientSourceResource::collection($clientSources),
                'meta' => [
                    'current_page' => $clientSources->currentPage(),
                    'last_page' => $clientSources->lastPage(),
                    'per_page' => $clientSources->perPage(),
                    'total' => $clientSources->total(),
                ],
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la récupération des sources de prospect.',
            ], 500);
        }
    }

    public function store(ClientSourceRequest $request): JsonResponse
    {
        try {
            $source = DB::transaction(function () use ($request) {
                $user = $request->user();

                $source = ClientSource::create($request->validated());

                $risk = AuditLog::riskLevel(AuditLog::CLIENT_SOURCE_CREATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::CLIENT_SOURCE_CREATED,
                    'description' => 'Création de la source prospect : '.$source->name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $user->name,
                        'client_source_id' => $source->id,
                        'name' => $source->name,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $source;
            });

            return response()->json([
                'success' => true,
                'message' => 'Source de prospect ajoutée avec succès.',
                'data' => new ClientSourceResource($source),
            ], 201);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création de la source de prospect.',
            ], 500);
        }
    }

    public function show(ClientSource $client_source): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new ClientSourceResource($client_source),
        ]);
    }

    public function update(ClientSourceRequest $request, ClientSource $client_source): JsonResponse
    {
        try {
            $source = DB::transaction(function () use ($request, $client_source) {
                $user = $request->user();
                $original = $client_source->getOriginal();

                $client_source->update($request->validated());

                $risk = AuditLog::riskLevel(AuditLog::CLIENT_SOURCE_UPDATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::CLIENT_SOURCE_UPDATED,
                    'description' => 'Modification de la source prospect : '.$client_source->name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'updated_by' => $user->name,
                        'client_source_id' => $client_source->id,
                        'before' => [
                            'name' => $original['name'] ?? null,
                            'color' => $original['color'] ?? null,
                            'status' => $original['status'] ?? null,
                        ],
                        'after' => [
                            'name' => $client_source->name,
                            'color' => $client_source->color,
                            'status' => $client_source->status,
                        ],
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $client_source;
            });

            return response()->json([
                'success' => true,
                'message' => 'Source de prospect modifiée avec succès.',
                'data' => new ClientSourceResource($source),
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification de la source de prospect.',
            ], 500);
        }
    }

    public function destroy(Request $request, ClientSource $client_source): JsonResponse
    {
        try {
            if ($client_source->clients()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de supprimer cette source car elle est utilisée par des clients.',
                ], 422);
            }

            DB::transaction(function () use ($request, $client_source) {
                $user = $request->user();
                $name = $client_source->name;
                $sourceId = $client_source->id;

                $client_source->delete();

                $risk = AuditLog::riskLevel(AuditLog::CLIENT_SOURCE_DELETED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::CLIENT_SOURCE_DELETED,
                    'description' => 'Suppression de la source prospect : '.$name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $user->name,
                        'client_source_id' => $sourceId,
                        'name' => $name,
                        'risk_label' => $risk['label'],
                    ],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Source de prospect supprimée avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression de la source de prospect.',
            ], 500);
        }
    }
}
