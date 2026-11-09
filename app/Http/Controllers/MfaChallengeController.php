<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PragmaRX\Google2FA\Google2FA;

class MfaChallengeController extends Controller
{
    public function index()
    {
        return view('auth.mfa-challenge');
    }

    public function verify(Request $request)
    {
        $request->validate([
            'code' => 'required|digits:6',
        ]);

        $user = Auth::user();

        $google2fa = new Google2FA;

        $secret = decrypt($user->two_factor_secret);

        $valid = $google2fa->verifyKey(
            $secret,
            $request->code
        );

        if (! $valid) {

            $risk = AuditLog::riskLevel('mfa_login_failed');

            AuditLog::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'action' => 'mfa_login_failed',
                'status' => 'failed',
                'reason' => 'Code MFA incorrect',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'risk_score' => $risk['score'],
                'details' => [
                    'user' => $user->name,
                    'method' => 'Google Authenticator',
                    'entered_code' => 'invalid',
                    'risk_label' => $risk['label'],
                ],
            ]);

            return back()->withErrors([
                'code' => 'Le code est incorrect.',
            ]);
        }

        session([
            'mfa_passed' => true,
        ]);

        $risk = AuditLog::riskLevel('mfa_login_success');

        AuditLog::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'action' => 'mfa_login_success',
            'status' => 'success',
            'reason' => 'Connexion validée par MFA',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'user' => $user->name,
                'method' => 'Google Authenticator',
                'device' => substr($request->userAgent(), 0, 100),
                'risk_label' => $risk['label'],
            ],
        ]);

        $intendedUrl = session()->pull('url.intended');

        return redirect()->to($intendedUrl ?? route('dashboard'));
    }
}
