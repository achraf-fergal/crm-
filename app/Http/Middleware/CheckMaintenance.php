<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Foundation\Http\MaintenanceModeBypassCookie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware de maintenance personnalisé.
 *
 * IMPORTANT : ce middleware doit TOUJOURS être exécuté APRÈS le middleware
 * `auth` (ou `auth:...`) pour que Auth::user() et les rôles/permissions
 * Spatie soient disponibles. Ne jamais l'ajouter au groupe `web` directement,
 * car le groupe web s'exécute avant l'authentification.
 */
class CheckMaintenance
{
    /**
     * Gère le mode maintenance personnalisé.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $downPath = storage_path('framework/down');

        try {
            $isEnabled = (bool) Setting::getValue('maintenance_mode', false);
        } catch (\Throwable $e) {
            // Table settings non disponible (tests SQLite non migré, etc.) : laisser passer.
            if (File::exists($downPath)) {
                File::delete($downPath);
            }

            return $next($request);
        }

        // Maintenance désactivée : nettoyer le fichier down et laisser passer.
        if (! $isEnabled) {
            if (File::exists($downPath)) {
                File::delete($downPath);
            }

            return $next($request);
        }

        // Maintenance activée : s'assurer que le fichier down existe.
        if (! File::exists($downPath)) {
            $this->activateDown($request);
        }

        $user = Auth::user();

        // Les utilisateurs avec la permission maintenance.manage (Super Admin, Admin)
        // peuvent toujours naviguer pendant la maintenance.
        if ($user && $user->hasPermissionTo('maintenance.manage')) {
            return $next($request);
        }

        // Si un utilisateur est authentifié mais n'a pas la permission maintenance.manage,
        // il est bloqué, même si son IP est dans la liste des IPs autorisées.
        // L'IP autorisée ne s'applique qu'aux visiteurs non authentifiés (routes publiques).
        if ($user) {
            return response()->view('errors.503', [
                'message' => Setting::getValue('maintenance_message', 'Le site est momentanément indisponible pour maintenance.'),
                'endTime' => Setting::getValue('maintenance_end_time', ''),
            ], 503);
        }

        // Pour les visiteurs non authentifiés : bypass par IP autorisée.
        $allowedIps = $this->getAllowedIps();
        $clientIp = $request->ip();
        if (IpUtils::checkIp($clientIp, $allowedIps)) {
            return $next($request);
        }

        // Bypass par cookie Laravel de maintenance.
        $secret = Setting::getValue('maintenance_bypass_secret');
        if ($secret &&
            $request->cookie('laravel_maintenance') &&
            MaintenanceModeBypassCookie::isValid($request->cookie('laravel_maintenance'), $secret)) {
            return $next($request);
        }

        // Bypass par session (créé lors de l'activation par un admin).
        if ($request->session()->get('maintenance_bypass') === true) {
            return $next($request);
        }

        return response()->view('errors.503', [
            'message' => Setting::getValue('maintenance_message', 'Le site est momentanément indisponible pour maintenance.'),
            'endTime' => Setting::getValue('maintenance_end_time', ''),
        ], 503);
    }

    /**
     * Active le fichier down de Laravel avec les paramètres de settings.
     */
    private function activateDown(Request $request): void
    {
        $allowedIps = $this->getAllowedIps();
        $message = Setting::getValue('maintenance_message', 'Le site est momentanément indisponible pour maintenance.');

        $secret = Setting::getValue('maintenance_bypass_secret');
        if (empty($secret)) {
            $secret = Str::random(32);
            Setting::setValue('maintenance_bypass_secret', $secret, [
                'type' => 'string',
                'group' => 'maintenance',
                'label' => 'Secret de bypass maintenance',
            ]);
        }

        $data = [
            'time' => time(),
            'message' => $message,
            'retry' => null,
            'secret' => $secret,
        ];

        if (! empty($allowedIps)) {
            $data['allowed'] = $allowedIps;
        }

        File::put(storage_path('framework/down'), json_encode($data, JSON_PRETTY_PRINT));
    }

    /**
     * Retourne la liste des IPs autorisées.
     *
     * @return array<int, string>
     */
    private function getAllowedIps(): array
    {
        $ips = Setting::getValue('maintenance_allowed_ips', '');

        return array_values(array_filter(array_map('trim', explode("\n", (string) $ips))));
    }
}
