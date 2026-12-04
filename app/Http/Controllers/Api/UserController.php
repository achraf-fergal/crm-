<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:users.view', only: ['index', 'show']),
            new Middleware('permission:users.create', only: ['store']),
            new Middleware('permission:users.edit', only: ['update']),
            new Middleware('permission:users.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des utilisateurs
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->search;

            $users = User::with('roles')
                ->when($search, function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                })
                ->paginate(10)
                ->withQueryString();

            return response()->json([
                'success' => true,
                'data' => UserResource::collection($users),
                'meta' => [
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                ],
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la récupération des utilisateurs.',
            ], 500);
        }
    }

    /**
     * Créer un utilisateur
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'name' => 'required|max:255',
                'email' => 'required|email|unique:users,email',
                'phone' => 'nullable|max:20',
                'address' => 'nullable|max:255',
                'birth_date' => 'nullable|date',
                'gender' => 'nullable|in:Homme,Femme',
                'status' => 'required|boolean',
                'role' => 'required',
                'avatar' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
                'password' => 'required|confirmed|min:8',
            ]);

            $roleModel = Role::where('name', $data['role'])->where('guard_name', 'web')->firstOrFail();
            $this->authorize('assignRole', $roleModel);

            $user = DB::transaction(function () use ($request, $data, $roleModel) {
                $authUser = $request->user();
                $role = $roleModel->name;

                if ($request->hasFile('avatar')) {
                    $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
                }

                $data['password'] = Hash::make($data['password']);

                $user = User::create($data);
                $user->assignRole($roleModel);

                $risk = AuditLog::riskLevel(AuditLog::USER_CREATED);

                AuditLog::create([
                    'user_id' => $authUser->id,
                    'action' => AuditLog::USER_CREATED,
                    'description' => 'Création de l\'utilisateur : '.$user->email,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $authUser->name,
                        'target_user' => $user->email,
                        'role' => $role,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $user;
            });

            return response()->json([
                'success' => true,
                'message' => 'Utilisateur ajouté avec succès.',
                'data' => new UserResource($user->load('roles')),
            ], 201);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création de l\'utilisateur.',
            ], 500);
        }
    }

    /**
     * Afficher un utilisateur
     */
    public function show(User $user): JsonResponse
    {
        $user->load('roles', 'loginHistories');

        return response()->json([
            'success' => true,
            'data' => new UserResource($user),
        ]);
    }

    /**
     * Modifier un utilisateur
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);

        try {
            $data = $request->validate([
                'name' => 'required|max:255',
                'email' => 'required|email|unique:users,email,'.$user->id,
                'phone' => 'nullable|max:20',
                'address' => 'nullable|max:255',
                'birth_date' => 'nullable|date',
                'gender' => 'nullable|in:Homme,Femme',
                'status' => 'required|boolean',
                'role' => 'required',
                'avatar' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
                'password' => 'nullable|confirmed|min:8',
            ]);

            $roleModel = Role::where('name', $data['role'])->where('guard_name', 'web')->firstOrFail();
            $this->authorize('assignRole', $roleModel);

            $user = DB::transaction(function () use ($request, $user, $data, $roleModel) {
                $authUser = $request->user();
                $role = $roleModel->name;

                if ($request->hasFile('avatar')) {
                    if ($user->avatar) {
                        Storage::disk('public')->delete($user->avatar);
                    }
                    $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
                } else {
                    $data['avatar'] = $user->avatar;
                }

                $passwordChanged = ! empty($data['password']);

                if ($passwordChanged) {
                    $data['password'] = Hash::make($data['password']);
                } else {
                    unset($data['password']);
                }

                unset($data['role']);

                $user->update($data);
                $user->syncRoles([$roleModel]);

                $risk = AuditLog::riskLevel(AuditLog::USER_UPDATED);

                AuditLog::create([
                    'user_id' => $authUser->id,
                    'action' => AuditLog::USER_UPDATED,
                    'description' => 'Modification de l\'utilisateur : '.$user->email,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'modified_by' => $authUser->name,
                        'target_user' => $user->email,
                        'role' => $role,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                if ($passwordChanged) {
                    $riskPassword = AuditLog::riskLevel(AuditLog::PASSWORD_CHANGED);

                    AuditLog::create([
                        'user_id' => $user->id,
                        'email' => $user->email,
                        'action' => AuditLog::PASSWORD_CHANGED,
                        'status' => 'success',
                        'reason' => 'Modifié par un administrateur ('.$authUser->name.')',
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'risk_score' => $riskPassword['score'],
                        'details' => [
                            'modified_by' => $authUser->name,
                            'target_user' => $user->email,
                            'risk_label' => $riskPassword['label'],
                        ],
                    ]);
                }

                return $user;
            });

            return response()->json([
                'success' => true,
                'message' => 'Utilisateur modifié avec succès.',
                'data' => new UserResource($user->load('roles')),
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification de l\'utilisateur.',
            ], 500);
        }
    }

    /**
     * Supprimer un utilisateur
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorize('delete', $user);

        try {
            DB::transaction(function () use ($request, $user) {
                $email = $user->email;
                $name = $user->name;

                $user->delete();

                $risk = AuditLog::riskLevel(AuditLog::USER_DELETED);

                AuditLog::create([
                    'user_id' => $request->user()->id,
                    'action' => AuditLog::USER_DELETED,
                    'description' => 'Suppression de l\'utilisateur : '.$email,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $request->user()->name,
                        'target_user' => $email,
                        'target_name' => $name,
                        'risk_label' => $risk['label'],
                    ],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Utilisateur supprimé avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression de l\'utilisateur.',
            ], 500);
        }
    }

    /**
     * Activer le MFA obligatoire pour un utilisateur
     */
    public function enableMfa(User $user): JsonResponse
    {
        try {
            $user->update([
                'mfa_enabled' => true,
            ]);

            $risk = AuditLog::riskLevel(AuditLog::MFA_REQUIRED);

            AuditLog::create([
                'user_id' => $this->currentUser()->getKey(),
                'action' => AuditLog::MFA_REQUIRED,
                'risk_score' => $risk['score'],
                'details' => [
                    'target_user' => $user->email,
                    'message' => 'MFA rendu obligatoire par Super Admin',
                    'risk_label' => $risk['label'],
                ],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'MFA obligatoire activé pour cet utilisateur',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de l\'activation du MFA.',
            ], 500);
        }
    }

    /**
     * Désactiver le MFA pour un utilisateur
     */
    public function disableMfa(User $user): JsonResponse
    {
        try {
            $user->forceFill([
                'mfa_enabled' => false,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();

            $risk = AuditLog::riskLevel(AuditLog::MFA_DISABLED);

            AuditLog::create([
                'user_id' => $this->currentUser()->getKey(),
                'action' => AuditLog::MFA_DISABLED,
                'risk_score' => $risk['score'],
                'details' => [
                    'target_user' => $user->email,
                    'risk_label' => $risk['label'],
                ],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'MFA désactivé avec succès',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la désactivation du MFA.',
            ], 500);
        }
    }

    private function currentUser(): User
    {
        /** @var User $user */
        $user = request()->user();

        return $user;
    }
}
