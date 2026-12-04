<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PropertyTypeRequest;
use App\Http\Resources\PropertyTypeResource;
use App\Models\AuditLog;
use App\Models\PropertyType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class PropertyTypeController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:property-types.view', only: ['index', 'show']),
            new Middleware('permission:property-types.create', only: ['store']),
            new Middleware('permission:property-types.edit', only: ['update']),
            new Middleware('permission:property-types.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des types de bien
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->search;

            $property_types = PropertyType::when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%");
            })
                ->latest()
                ->paginate(10)
                ->withQueryString();

            return response()->json([
                'success' => true,
                'data' => PropertyTypeResource::collection($property_types),
                'meta' => [
                    'current_page' => $property_types->currentPage(),
                    'last_page' => $property_types->lastPage(),
                    'per_page' => $property_types->perPage(),
                    'total' => $property_types->total(),
                ],
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la récupération des types de bien.',
            ], 500);
        }
    }

    /**
     * Créer un type de bien
     */
    public function store(PropertyTypeRequest $request): JsonResponse
    {
        try {
            $property_type = DB::transaction(function () use ($request) {
                $user = $request->user();
                $data = $request->validated();
                $data['fields'] = $this->collectFields($request);

                $property_type = PropertyType::create($data);

                $risk = AuditLog::riskLevel('property_type_created');

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'property_type_created',
                    'description' => 'Création du type de bien : '.$property_type->name,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $user->name,
                        'property_type_id' => $property_type->id,
                        'name' => $property_type->name,
                        'fields' => $property_type->fields,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $property_type;
            });

            return response()->json([
                'success' => true,
                'message' => 'Type de bien ajouté avec succès.',
                'data' => new PropertyTypeResource($property_type),
            ], 201);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création du type de bien.',
            ], 500);
        }
    }

    /**
     * Afficher un type de bien
     */
    public function show(PropertyType $property_type): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new PropertyTypeResource($property_type),
        ]);
    }

    /**
     * Modifier un type de bien
     */
    public function update(PropertyTypeRequest $request, PropertyType $property_type): JsonResponse
    {
        try {
            $property_type = DB::transaction(function () use ($request, $property_type) {
                $user = $request->user();
                $original = $property_type->getOriginal();

                $data = $request->validated();
                $data['fields'] = $this->collectFields($request);

                $property_type->update($data);

                $risk = AuditLog::riskLevel('property_type_updated');

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'property_type_updated',
                    'description' => 'Modification du type de bien : '.$property_type->name,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'updated_by' => $user->name,
                        'property_type_id' => $property_type->id,
                        'before' => [
                            'name' => $original['name'] ?? null,
                            'fields' => $original['fields'] ?? null,
                        ],
                        'after' => [
                            'name' => $property_type->name,
                            'fields' => $property_type->fields,
                        ],
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $property_type;
            });

            return response()->json([
                'success' => true,
                'message' => 'Type de bien modifié avec succès.',
                'data' => new PropertyTypeResource($property_type),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification du type de bien.',
            ], 500);
        }
    }

    /**
     * Supprimer un type de bien
     */
    public function destroy(Request $request, PropertyType $property_type): JsonResponse
    {
        try {
            DB::transaction(function () use ($request, $property_type) {
                $user = $request->user();
                $name = $property_type->name;
                $property_typeId = $property_type->id;
                $fields = $property_type->fields;

                $property_type->delete();

                $risk = AuditLog::riskLevel('property_type_deleted');

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'property_type_deleted',
                    'description' => 'Suppression du type de bien : '.$name,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $user->name,
                        'property_type_id' => $property_typeId,
                        'name' => $name,
                        'fields' => $fields,
                        'risk_label' => $risk['label'],
                    ],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Type de bien supprimé avec succès.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression du type de bien.',
            ], 500);
        }
    }

    /**
     * Collecte et formate les champs personnalisés du type de bien.
     */
    protected function collectFields(Request $request): array
    {
        $fields = [];

        if ($request->has('fields.name')) {
            foreach ($request->input('fields.name', []) as $index => $name) {
                if (! empty($name)) {
                    $fields[$name] = $request->input("fields.type.{$index}");
                }
            }
        }

        return $fields;
    }
}
