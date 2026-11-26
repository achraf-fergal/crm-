<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoleResource;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class RoleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:roles.view', only: ['index', 'show']),
            new Middleware('permission:roles.create', only: ['store']),
            new Middleware('permission:roles.edit', only: ['update']),
            new Middleware('permission:roles.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des rôles
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->search;

            $roles = Role::with('permissions')
                ->when($search, function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%");
                })
                ->latest()
                ->paginate(10)
                ->withQueryString();

            return response()->json([
                'success' => true,
                'data' => RoleResource::collection($roles),
                'meta' => [
                    'current_page' => $roles->currentPage(),
                    'last_page' => $roles->lastPage(),
                    'per_page' => $roles->perPage(),
                    'total' => $roles->total(),
                ],
            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la récupération des rôles.',
            ], 500);

        }
    }

    /**
     * Créer un rôle
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:roles,name',
                'permissions' => 'nullable|array',
                'permissions.*' => [
                    'required',
                    'string',
                    'distinct',
                    Rule::exists('permissions', 'name')->where('guard_name', 'web'),
                ],
            ]);

            $permissions = $validated['permissions'] ?? [];
            $globalPermission = 'project-api-connections.manage-all';
            $allowedGlobalRoles = ['Administrateur', 'Super Administrateur'];

            if (
                in_array($globalPermission, $permissions, true)
                && ! in_array($validated['name'], $allowedGlobalRoles, true)
            ) {
                throw ValidationException::withMessages([
                    'permissions' => [
                        'La gestion globale des connexions Maquette est réservée aux administrateurs.',
                    ],
                ]);
            }

            $role = DB::transaction(function () use ($request, $validated, $permissions) {
                $user = $request->user();

                $role = Role::create([
                    'name' => $validated['name'],
                ]);

                if (! empty($permissions)) {
                    $role->syncPermissions($permissions);
                }

                $risk = AuditLog::riskLevel(AuditLog::ROLE_CREATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::ROLE_CREATED,
                    'description' => 'Création du rôle : '.$role->name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $user->name,
                        'role' => $role->name,
                        'permissions' => $permissions,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $role;
            });

            return response()->json([
                'success' => true,
                'message' => 'Rôle ajouté avec succès.',
                'data' => new RoleResource($role->load('permissions')),
            ], 201);

        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création du rôle.',
            ], 500);
        }
    }

    /**
     * Afficher un rôle
     */
    public function show(Role $role): JsonResponse
    {
        $this->authorize('view', $role);

        $role->load('permissions');

        return response()->json([
            'success' => true,
            'data' => new RoleResource($role),
        ]);
    }

    /**
     * Modifier un rôle
     */
    public function update(Request $request, Role $role): JsonResponse
    {
        $this->authorize('update', $role);

        try {
            $validated = $request->validate([
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('roles', 'name')->ignore($role->id),
                ],
                'permissions' => 'nullable|array',
                'permissions.*' => [
                    'required',
                    'string',
                    'distinct',
                    Rule::exists('permissions', 'name')->where('guard_name', 'web'),
                ],
            ]);

            $permissions = $validated['permissions'] ?? [];
            $globalPermission = 'project-api-connections.manage-all';
            $allowedGlobalRoles = ['Administrateur', 'Super Administrateur'];

            if (
                in_array($globalPermission, $permissions, true)
                && ! in_array($validated['name'], $allowedGlobalRoles, true)
            ) {
                throw ValidationException::withMessages([
                    'permissions' => [
                        'La gestion globale des connexions Maquette est réservée aux administrateurs.',
                    ],
                ]);
            }

            $role = DB::transaction(function () use ($request, $role, $validated, $permissions) {
                $user = $request->user();

                $oldName = $role->name;
                $oldPermissions = $role->permissions->pluck('name')->toArray();

                $role->update([
                    'name' => $validated['name'],
                ]);

                $role->syncPermissions($permissions);

                $risk = AuditLog::riskLevel(AuditLog::ROLE_UPDATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::ROLE_UPDATED,
                    'description' => 'Modification du rôle : '.$role->name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'modified_by' => $user->name,
                        'role' => $role->name,
                        'before' => [
                            'name' => $oldName,
                            'permissions' => $oldPermissions,
                        ],
                        'after' => [
                            'name' => $role->name,
                            'permissions' => $permissions,
                        ],
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $role;
            });

            return response()->json([
                'success' => true,
                'message' => 'Rôle modifié avec succès.',
                'data' => new RoleResource($role->load('permissions')),
            ]);

        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification du rôle.',
            ], 500);
        }
    }

    /**
     * Supprimer un rôle
     */
    public function destroy(Request $request, Role $role): JsonResponse
    {
        $this->authorize('delete', $role);

        try {

            DB::transaction(function () use ($request, $role) {

                $user = $request->user();
                $name = $role->name;

                $role->delete();

                $risk = AuditLog::riskLevel(AuditLog::ROLE_DELETED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::ROLE_DELETED,
                    'description' => 'Suppression du rôle : '.$name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $user->name,
                        'role' => $name,
                        'risk_label' => $risk['label'],
                    ],
                ]);

            });

            return response()->json([
                'success' => true,
                'message' => 'Rôle supprimé.',
            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression du rôle.',
            ], 500);

        }
    }
}
