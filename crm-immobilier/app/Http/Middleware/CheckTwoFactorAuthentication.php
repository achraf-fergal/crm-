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

        // Cas 1 : MFA rendu obligatoire par l'admin, mais jamais configuré par l'utilisateur
        if ($user->mfa_enabled && ! $user->two_factor_confirmed_at) {

            return redirect()
                ->route('security.index')
                ->with('warning', 'La configuration du MFA est obligatoire. Veuillez le configurer pour continuer.');

        }

        // Cas 2 : MFA non configuré du tout (ni obligatoire, ni activé par l'utilisateur) -> on laisse passer
        if (! $user->two_factor_secret || ! $user->two_factor_confirmed_at) {
            return $next($request);
        }

        // Cas 3 : MFA configuré et déjà vérifié pour cette session
        if (session('mfa_passed')) {
            return $next($request);
        }

        // Cas 4 : MFA configuré, session non vérifiée -> demander le code
        session()->put('url.intended', $request->fullUrl());

        return redirect()->route('mfa.challenge');
    }
}
