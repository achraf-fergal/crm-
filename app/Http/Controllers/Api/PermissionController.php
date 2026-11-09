<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PermissionResource;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:permissions.view', only: ['index', 'show']),
            new Middleware('permission:permissions.create', only: ['store']),
            new Middleware('permission:permissions.edit', only: ['update']),
            new Middleware('permission:permissions.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des permissions
     */
    public function index(Request $request): JsonResponse
    {
        $search = $request->search;

        $permissions = Permission::when($search, function ($query) use ($search) {
            $query->where('name', 'like', "%{$search}%");
        })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'data' => PermissionResource::collection($permissions),
            'meta' => [
                'current_page' => $permissions->currentPage(),
                'last_page' => $permissions->lastPage(),
                'per_page' => $permissions->perPage(),
                'total' => $permissions->total(),
            ],
        ]);
    }

    /**
     * Créer une permission
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $permission = DB::transaction(function () use ($request) {
                $validated = $request->validate([
                    'name' => 'required|unique:permissions,name',
                ]);

                $user = $request->user();

                $permission = Permission::create([
                    'name' => $validated['name'],
                    'guard_name' => 'web',
                ]);

                $risk = AuditLog::riskLevel('permission_created');

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'permission_created',
                    'description' => 'Création de la permission : '.$permission->name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $user->name,
                        'permission' => $permission->name,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $permission;
            });

            return response()->json([
                'success' => true,
                'message' => 'Permission ajoutée avec succès.',
                'data' => new PermissionResource($permission),
            ], 201);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création de la permission.',
            ], 500);
        }
    }

    /**
     * Afficher une permission
     */
    public function show(Permission $permission): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new PermissionResource($permission),
        ]);
    }

    /**
     * Modifier une permission
     */
    public function update(Request $request, Permission $permission): JsonResponse
    {
        try {
            $permission = DB::transaction(function () use ($request, $permission) {
                $validated = $request->validate([
                    'name' => 'required|unique:permissions,name,'.$permission->id,
                ]);

                $user = $request->user();
                $oldName = $permission->name;

                $permission->update([
                    'name' => $validated['name'],
                ]);

                $risk = AuditLog::riskLevel('permission_updated');

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'permission_updated',
                    'description' => 'Modification de la permission : '.$oldName.' → '.$permission->name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'modified_by' => $user->name,
                        'old_name' => $oldName,
                        'new_name' => $permission->name,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $permission;
            });

            return response()->json([
                'success' => true,
                'message' => 'Permission modifiée avec succès.',
                'data' => new PermissionResource($permission),
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification de la permission.',
            ], 500);
        }
    }

    /**
     * Supprimer une permission
     */
    public function destroy(Request $request, Permission $permission): JsonResponse
    {
        try {
            DB::transaction(function () use ($request, $permission) {
                $user = $request->user();
                $name = $permission->name;

                $permission->delete();

                $risk = AuditLog::riskLevel('permission_deleted');

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'permission_deleted',
                    'description' => 'Suppression de la permission : '.$name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $user->name,
                        'permission' => $name,
                        'risk_label' => $risk['label'],
                    ],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Permission supprimée avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression de la permission.',
            ], 500);
        }
    }
}
