<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\AuditLog;
use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Jenssegers\Agent\Agent;
use PragmaRX\Google2FA\Google2FA;
use Illuminate\Contracts\Encryption\DecryptException;
class AuthController extends Controller
{
    /**
     * Connexion API.
     * Si l'utilisateur a activé le MFA, retourne un login_token temporaire
     * qu'il faudra valider via /api/mfa/verify.
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $request->email)->first();

if (
    ! $user ||
    ! (bool) $user->status ||
    ! Hash::check($request->password, $user->password)
) {
    $this->logLoginFailed(
        $request,
        $user?->email ?? $request->email,
        $user?->id
    );

    throw ValidationException::withMessages([
        'email' => ['Les identifiants sont incorrects.'],
    ]);
}

$hasConfirmedMfa = filled($user->two_factor_secret)
    && $user->two_factor_confirmed_at !== null;

$hasIncompleteMfaState = (bool) $user->mfa_enabled
    || $user->two_factor_confirmed_at !== null;

// MFA obligatoire mais configuration incomplète.
if ($hasIncompleteMfaState && ! $hasConfirmedMfa) {
    $this->logMfaRequired($request, $user);

    return response()->json([
        'success' => false,
        'code' => 'mfa_setup_required',
        'mfa_required' => true,
        'mfa_setup_required' => true,
        'message' => 'La configuration MFA doit être terminée avant la connexion.',
    ], 403);
}

// MFA activé et confirmé, que ce soit par l'utilisateur
// ou rendu obligatoire par l'administrateur.
if ($hasConfirmedMfa) {
    $loginToken = Str::random(64);

    Cache::put(
        "mfa_login_{$loginToken}",
        $user->id,
        now()->addMinutes(5)
    );

    $this->logMfaRequired($request, $user);

    return response()->json([
        'success' => true,
        'message' => 'Veuillez valider le code MFA.',
        'mfa_required' => true,
        'login_token' => $loginToken,
    ]);
}

        $token = $user->createToken('crm-api')->plainTextToken;

        $this->createLoginHistory($request, $user);
        $this->logLoginSuccess($request, $user);

        return response()->json([
            'success' => true,
            'message' => 'Connexion réussie.',
            'token' => $token,
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Vérifie le code MFA et retourne le token Sanctum définitif.
     */

public function verifyMfa(Request $request): JsonResponse
{
    $request->validate([
        'login_token' => ['required', 'string'],
        'code' => ['required', 'digits:6'],
    ]);

    $cacheKey = "mfa_login_{$request->login_token}";
    $userId = Cache::get($cacheKey);

    // Vérifier le token temporaire MFA.
    if (! $userId) {
        return response()->json([
            'success' => false,
            'message' => 'Session MFA expirée ou invalide.',
        ], 422);
    }

    $user = User::find($userId);

    // Vérifier que l'utilisateur existe.
    if (! $user) {
        Cache::forget($cacheKey);

        return response()->json([
            'success' => false,
            'message' => 'Utilisateur introuvable.',
        ], 422);
    }

    // Refuser la connexion si le compte est désactivé.
    if (! (bool) $user->status) {
        Cache::forget($cacheKey);

        $this->logLoginFailed(
            $request,
            $user->email,
            $user->id
        );

        return response()->json([
            'success' => false,
            'message' => 'Ce compte est désactivé.',
        ], 403);
    }

    // Vérifier que le MFA est configuré et confirmé.
    if (
        blank($user->two_factor_secret) ||
        ! $user->two_factor_confirmed_at
    ) {
        Cache::forget($cacheKey);

        return response()->json([
            'success' => false,
            'message' => 'Le MFA n\'est pas configuré ou confirmé.',
        ], 422);
    }

    // Déchiffrer le secret MFA.
    try {
        $secret = decrypt($user->two_factor_secret);
    } catch (DecryptException $exception) {
        Cache::forget($cacheKey);
        report($exception);

        return response()->json([
            'success' => false,
            'message' => 'La configuration MFA est invalide. Veuillez contacter l’administrateur.',
        ], 422);
    }

    if (! is_string($secret) || $secret === '') {
        Cache::forget($cacheKey);

        return response()->json([
            'success' => false,
            'message' => 'La configuration MFA est invalide.',
        ], 422);
    }

    // Vérifier le code Google Authenticator.
    $google2fa = new Google2FA;
    $valid = $google2fa->verifyKey($secret, $request->code);

    if (! $valid) {
        $this->logMfaFailed($request, $user);

        return response()->json([
            'success' => false,
            'message' => 'Code MFA incorrect.',
        ], 422);
    }

    // Le MFA est validé : supprimer le token temporaire.
    Cache::forget($cacheKey);

    // Créer le token API définitif.
    $token = $user->createToken('crm-api')->plainTextToken;

    $this->createLoginHistory($request, $user);
    $this->logMfaSuccess($request, $user);

    return response()->json([
        'success' => true,
        'message' => 'Connexion réussie.',
        'token' => $token,
        'user' => new UserResource($user),
    ]);
}


    /**
     * Déconnexion API.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->user()->currentAccessToken()->delete();

        $this->closeLoginHistory($user);
        $this->logLogout($request, $user);

        return response()->json([
            'success' => true,
            'message' => 'Déconnexion réussie.',
        ]);
    }

    /**
     * Utilisateur connecté.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new UserResource($request->user()),
        ]);
    }

    /**
     * Crée une entrée dans l'historique de connexion.
     */
    protected function createLoginHistory(Request $request, User $user): void
    {
        $agent = new Agent;

        $user->update([
            'last_login_at' => now(),
        ]);

        LoginHistory::create([
            'user_id' => $user->id,
            'ip_address' => $request->ip(),
            'browser' => $agent->browser(),
            'platform' => $agent->platform(),
            'device' => $agent->device(),
            'status' => 'Active',
            'login_at' => now(),
        ]);
    }

    /**
     * Ferme la dernière session active dans l'historique.
     */
    protected function closeLoginHistory(User $user): void
    {
        $login = LoginHistory::where('user_id', $user->id)
            ->where('status', 'Active')
            ->latest()
            ->first();

        if ($login) {
            $logout = now();
            $duration = $login->login_at->diffInSeconds($logout, true);

            $login->update([
                'logout_at' => $logout,
                'duration' => $duration,
                'status' => 'Déconnecté',
            ]);
        }
    }

    /**
     * Journalise une connexion API réussie.
     */
    protected function logLoginSuccess(Request $request, User $user): void
    {
        $risk = AuditLog::riskLevel(AuditLog::LOGIN_SUCCESS);

        AuditLog::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'action' => AuditLog::LOGIN_SUCCESS,
            'status' => 'success',
            'reason' => 'Connexion API réussie',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'user' => $user->name,
                'method' => 'API token',
                'device' => substr($request->userAgent() ?? '', 0, 100),
                'risk_label' => $risk['label'],
            ],
        ]);
    }

    /**
     * Journalise une connexion API échouée.
     */
    protected function logLoginFailed(Request $request, string $email, ?int $userId = null): void
    {
        $risk = AuditLog::riskLevel(AuditLog::LOGIN_FAILED);

        AuditLog::create([
            'user_id' => $userId,
            'email' => $email,
            'action' => AuditLog::LOGIN_FAILED,
            'status' => 'failed',
            'reason' => 'Identifiants API incorrects',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'email' => $email,
                'method' => 'API token',
                'device' => substr($request->userAgent() ?? '', 0, 100),
                'risk_label' => $risk['label'],
            ],
        ]);
    }

    /**
     * Journalise quand le MFA est requis lors du login.
     */
    protected function logMfaRequired(Request $request, User $user): void
    {
        $risk = AuditLog::riskLevel(AuditLog::MFA_REQUIRED);

        AuditLog::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'action' => AuditLog::MFA_REQUIRED,
            'status' => 'success',
            'reason' => 'MFA requis pour connexion API',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'user' => $user->name,
                'method' => 'API token',
                'device' => substr($request->userAgent() ?? '', 0, 100),
                'risk_label' => $risk['label'],
            ],
        ]);
    }

    /**
     * Journalise un MFA API réussi.
     */
    protected function logMfaSuccess(Request $request, User $user): void
    {
        $risk = AuditLog::riskLevel(AuditLog::MFA_LOGIN_SUCCESS);

        AuditLog::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'action' => AuditLog::MFA_LOGIN_SUCCESS,
            'status' => 'success',
            'reason' => 'Connexion API validée par MFA',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'user' => $user->name,
                'method' => 'Google Authenticator',
                'device' => substr($request->userAgent() ?? '', 0, 100),
                'risk_label' => $risk['label'],
            ],
        ]);
    }

    /**
     * Journalise un MFA API échoué.
     */
    protected function logMfaFailed(Request $request, User $user): void
    {
        $risk = AuditLog::riskLevel(AuditLog::MFA_LOGIN_FAILED);

        AuditLog::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'action' => AuditLog::MFA_LOGIN_FAILED,
            'status' => 'failed',
            'reason' => 'Code MFA API incorrect',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'user' => $user->name,
                'method' => 'Google Authenticator',
                'device' => substr($request->userAgent() ?? '', 0, 100),
                'risk_label' => $risk['label'],
            ],
        ]);
    }

    /**
     * Journalise une déconnexion API.
     */
    protected function logLogout(Request $request, User $user): void
    {
        $risk = AuditLog::riskLevel(AuditLog::LOGOUT);

        AuditLog::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'action' => AuditLog::LOGOUT,
            'status' => 'success',
            'reason' => 'Déconnexion API',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'user' => $user->name,
                'method' => 'API token',
                'device' => substr($request->userAgent() ?? '', 0, 100),
                'risk_label' => $risk['label'],
            ],
        ]);
    }
}
