<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Resources\UserResource;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    /**
     * Afficher le profil de l'utilisateur connecté.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load('loginHistories');

        $stats = [
            'total' => $user->loginHistories()->count(),
            'active' => $user->loginHistories()->where('status', 'Active')->count(),
            'failed_logins' => AuditLog::where('user_id', $user->id)
                ->where('action', AuditLog::LOGIN_FAILED)
                ->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'user' => new UserResource($user),
                'stats' => $stats,
            ],
        ]);
    }

    /**
     * Mettre à jour le profil de l'utilisateur connecté.
     */
    public function update(ProfileUpdateRequest $request): JsonResponse
    {
        try {
            $user = $request->user();
            $original = $user->getOriginal();
            $validated = $request->validated();

            $avatarChanged = false;
            $emailChanged = $user->email !== ($validated['email'] ?? $user->email);

            if ($request->hasFile('avatar')) {
                if ($user->avatar) {
                    Storage::disk('public')->delete($user->avatar);
                }
                $validated['avatar'] = $request->file('avatar')->store('avatars', 'public');
                $avatarChanged = true;
            }

            $user->fill($validated);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();

            $risk = AuditLog::riskLevel(AuditLog::PROFILE_UPDATED);

            AuditLog::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'action' => AuditLog::PROFILE_UPDATED,
                'status' => 'success',
                'reason' => 'Mise à jour du profil via API',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'risk_score' => $risk['score'],
                'details' => [
                    'updated_by' => $user->name,
                    'email_changed' => $emailChanged,
                    'avatar_changed' => $avatarChanged,
                    'before' => [
                        'name' => $original['name'] ?? null,
                        'email' => $original['email'] ?? null,
                        'phone' => $original['phone'] ?? null,
                        'birth_date' => $original['birth_date'] ?? null,
                        'gender' => $original['gender'] ?? null,
                        'address' => $original['address'] ?? null,
                        'avatar' => $original['avatar'] ?? null,
                    ],
                    'after' => [
                        'name' => $user->name,
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'birth_date' => $user->birth_date,
                        'gender' => $user->gender,
                        'address' => $user->address,
                        'avatar' => $user->avatar,
                    ],
                    'risk_label' => $risk['label'],
                ],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Profil mis à jour avec succès.',
                'data' => new UserResource($user),
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la mise à jour du profil.',
            ], 500);
        }
    }

    /**
     * Changer le mot de passe de l'utilisateur connecté.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Le mot de passe actuel est incorrect.'],
            ]);
        }

        try {
            $user->update([
                'password' => Hash::make($request->password),
            ]);

            $risk = AuditLog::riskLevel(AuditLog::PASSWORD_CHANGED);

            AuditLog::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'action' => AuditLog::PASSWORD_CHANGED,
                'status' => 'success',
                'reason' => 'Changement de mot de passe via API',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'risk_score' => $risk['score'],
                'details' => [
                    'user' => $user->name,
                    'risk_label' => $risk['label'],
                ],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Mot de passe mis à jour avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors du changement de mot de passe.',
            ], 500);
        }
    }

    /**
     * Supprimer le compte de l'utilisateur connecté.
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate([
            'password' => ['required'],
        ]);

        $user = $request->user();

        if (! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['Le mot de passe est incorrect.'],
            ]);
        }

        try {
            $userId = $user->id;
            $email = $user->email;
            $name = $user->name;
            $avatar = $user->avatar;

            if ($avatar) {
                Storage::disk('public')->delete($avatar);
            }

            $risk = AuditLog::riskLevel(AuditLog::ACCOUNT_DELETED);

            AuditLog::create([
                'user_id' => $userId,
                'email' => $email,
                'action' => AuditLog::ACCOUNT_DELETED,
                'status' => 'success',
                'reason' => 'Suppression du compte par l\'utilisateur via API',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'risk_score' => $risk['score'],
                'details' => [
                    'deleted_by' => $name,
                    'user_id' => $userId,
                    'email' => $email,
                    'risk_label' => $risk['label'],
                ],
            ]);

            $user->tokens()->delete();
            $user->delete();

            return response()->json([
                'success' => true,
                'message' => 'Compte supprimé avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression du compte.',
            ], 500);
        }
    }
}
