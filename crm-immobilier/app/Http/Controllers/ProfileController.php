<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\AuditLog;
use App\Models\LoginHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        $sessions = $user->loginHistories()->latest()->take(10)->get();

        $stats = [
            'total' => $user->loginHistories()->count(),
            'active' => $user->loginHistories()->where('status', 'Active')->count(),
            'failed_logins' => AuditLog::where('user_id', $user->id)
                ->where('action', 'login_failed')
                ->count(),
        ];

        return view('profile.edit', [
            'user' => $user,
            'sessions' => $sessions,
            'stats' => $stats,
        ]);
    }

    public function logoutOtherSessions(Request $request): RedirectResponse
    {
        $request->validateWithBag('logoutOtherSessions', [
            'password' => ['required', 'current_password'],
        ]);

        Auth::logoutOtherDevices($request->password);

        $currentSessionId = $request->user()
            ->loginHistories()
            ->where('status', 'Active')
            ->latest()
            ->value('id');

        LoginHistory::where('user_id', $request->user()->id)
            ->where('status', 'Active')
            ->where('id', '!=', $currentSessionId)
            ->update([
                'logout_at' => now(),
                'status' => 'Déconnecté',
            ]);

        $risk = AuditLog::riskLevel('logout_other_sessions');

        AuditLog::create([
            'user_id' => $request->user()->id,
            'email' => $request->user()->email,
            'action' => 'logout_other_sessions',
            'status' => 'success',
            'reason' => 'Déconnexion des autres sessions',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'user' => $request->user()->name,
                'risk_label' => $risk['label'],
            ],
        ]);

        return back()->with('status', 'other-sessions-logged-out');
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        $original = $user->getOriginal();

        $validated = $request->validated();

        $emailChanged = $user->email !== ($validated['email'] ?? $user->email);

        $avatarChanged = false;

        // Gestion de l'upload de l'avatar
        if ($request->hasFile('avatar')) {

            // Supprimer l'ancienne photo si elle existe
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }

            // Stocker la nouvelle photo
            $validated['avatar'] = $request->file('avatar')->store('avatars', 'public');

            $avatarChanged = true;
        }

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $risk = AuditLog::riskLevel('profile_updated');

        AuditLog::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'action' => 'profile_updated',
            'status' => 'success',
            'reason' => 'Mise à jour du profil',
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

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $userId = $user->id;
        $email = $user->email;
        $name = $user->name;
        $avatar = $user->avatar;

        Auth::logout();

        // Supprimer la photo de profil du disque avant de supprimer le compte
        if ($avatar) {
            Storage::disk('public')->delete($avatar);
        }

        $risk = AuditLog::riskLevel('account_deleted');

        AuditLog::create([
            'user_id' => $userId,
            'email' => $email,
            'action' => 'account_deleted',
            'status' => 'success',
            'reason' => 'Suppression du compte par l\'utilisateur',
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

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
