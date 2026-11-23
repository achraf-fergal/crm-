<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || (bool) $user->status) {
            return $next($request);
        }

        // Autoriser la déconnexion.
        if (
            $request->routeIs('logout') ||
            $request->is('api/logout')
        ) {
            return $next($request);
        }

        // Refuser les requêtes API et JSON.
        if (
            $request->is('api/*') ||
            $request->expectsJson()
        ) {
            return response()->json([
                'success' => false,
                'code' => 'account_disabled',
                'message' => 'Votre compte est désactivé.',
            ], 403);
        }

        // Déconnecter l'utilisateur désactivé.
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()
            ->route('login')
            ->withErrors([
                'email' => 'Votre compte est désactivé. Contactez l’administrateur.',
            ]);
    }
}
