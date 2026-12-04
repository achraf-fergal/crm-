<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClientFieldRequest;
use App\Http\Resources\ClientFieldResource;
use App\Models\AuditLog;
use App\Models\ClientField;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class ClientFieldController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:client-fields.view', only: ['index', 'show']),
            new Middleware('permission:client-fields.create', only: ['store']),
            new Middleware('permission:client-fields.edit', only: ['update']),
            new Middleware('permission:client-fields.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des champs personnalisés
     */
    public function index(Request $request): JsonResponse
    {
        $search = $request->search;

        $client_fields = ClientField::when($search, function ($query) use ($search) {

            $query->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")
                ->orWhere('type', 'like', "%{$search}%");

        })

            ->orderBy('sort_order')
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'data' => ClientFieldResource::collection($client_fields),
            'meta' => [
                'current_page' => $client_fields->currentPage(),
                'last_page' => $client_fields->lastPage(),
                'per_page' => $client_fields->perPage(),
                'total' => $client_fields->total(),
            ],
        ]);
    }

    /**
     * Créer un champ personnalisé
     */
    public function store(ClientFieldRequest $request): JsonResponse
    {
        try {

            $client_field = DB::transaction(function () use ($request) {

                $user = $request->user();

                $client_field = ClientField::create($request->validated());

                $risk = AuditLog::riskLevel(AuditLog::CLIENT_FIELD_CREATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::CLIENT_FIELD_CREATED,
                    'description' => 'Création du champ : '.$client_field->name,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $user->name,
                        'field_id' => $client_field->id,
                        'name' => $client_field->name,
                        'slug' => $client_field->slug,
                        'type' => $client_field->type,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $client_field;

            });

            return response()->json([
                'success' => true,
                'message' => 'Champ créé avec succès.',
                'data' => new ClientFieldResource($client_field),
            ], 201);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création du champ.',
            ], 500);

        }
    }

    /**
     * Afficher un champ personnalisé
     */
    public function show(ClientField $client_field): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new ClientFieldResource($client_field),
        ]);
    }

    /**
     * Modifier un champ personnalisé
     */
    public function update(ClientFieldRequest $request, ClientField $client_field): JsonResponse
    {
        try {

            $client_field = DB::transaction(function () use ($request, $client_field) {

                $user = $request->user();
                $original = $client_field->getOriginal();

                $client_field->update($request->validated());

                $risk = AuditLog::riskLevel(AuditLog::CLIENT_FIELD_UPDATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::CLIENT_FIELD_UPDATED,
                    'description' => 'Modification du champ : '.$client_field->name,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'updated_by' => $user->name,
                        'field_id' => $client_field->id,
                        'before' => $original,
                        'after' => $client_field->fresh()->toArray(),
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $client_field;

            });

            return response()->json([
                'success' => true,
                'message' => 'Champ modifié avec succès.',
                'data' => new ClientFieldResource($client_field->fresh()),
            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification du champ.',
            ], 500);

        }
    }

    /**
     * Supprimer un champ personnalisé
     */
    public function destroy(Request $request, ClientField $client_field): JsonResponse
    {
        try {

            DB::transaction(function () use ($request, $client_field) {

                $user = $request->user();

                $name = $client_field->name;
                $fieldId = $client_field->id;

                $client_field->delete();

                $risk = AuditLog::riskLevel(AuditLog::CLIENT_FIELD_DELETED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::CLIENT_FIELD_DELETED,
                    'description' => 'Suppression du champ : '.$name,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $user->name,
                        'field_id' => $fieldId,
                        'name' => $name,
                        'risk_label' => $risk['label'],
                    ],
                ]);

            });

            return response()->json([
                'success' => true,
                'message' => 'Champ supprimé avec succès.',
            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression du champ.',
            ], 500);

        }
    }
}
