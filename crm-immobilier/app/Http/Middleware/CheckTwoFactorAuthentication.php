<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckTwoFactorAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        // Routes toujours autorisées, quel que soit l'état MFA
        if (
            $request->routeIs('two-factor.*') ||
            $request->routeIs('security.*') ||
            $request->routeIs('logout')
        ) {
            return $next($request);
        }

$hasSecret = filled($user->two_factor_secret);
$isConfirmed = $user->two_factor_confirmed_at !== null;

// MFA imposé par l'administrateur : la configuration doit être complète.
if ($user->mfa_enabled && (! $hasSecret || ! $isConfirmed)) {
    return redirect()
        ->route('security.index')
        ->with(
            'warning',
            'La configuration du MFA est obligatoire. Veuillez le configurer pour continuer.'
        );
}

// État incohérent : confirmation présente, mais secret absent.
if ($isConfirmed && ! $hasSecret) {
    return redirect()
        ->route('security.index')
        ->with(
            'warning',
            'La configuration MFA doit être vérifiée.'
        );
}

            // MFA non configuré ou configuration en cours, sans obligation administrative.
            if (! $hasSecret || ! $isConfirmed) {
                return $next($request);
            }

            // MFA confirmé et déjà validé dans cette session.
            if (session('mfa_passed')) {
                return $next($request);
            }



        // Cas 4 : MFA configuré, session non vérifiée -> demander le code
        session()->put('url.intended', $request->fullUrl());

        return redirect()->route('mfa.challenge');
    }
}
