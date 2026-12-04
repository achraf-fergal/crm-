<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Jenssegers\Agent\Agent;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $agent = new Agent;

        AuditLog::create([
            'user_id' => $request->user()->id,
            'email' => $request->user()->email,
            'action' => 'password_changed',
            'status' => 'success',
            'reason' => "Changé par l'utilisateur lui-même",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'details' => [
                'browser' => $agent->browser(),
                'platform' => $agent->platform(),
            ],
        ]);

        return back()->with('status', 'password-updated');
    }
}
