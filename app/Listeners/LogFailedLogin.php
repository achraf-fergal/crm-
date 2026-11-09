<?php

namespace App\Listeners;

use App\Models\AuditLog;
use Illuminate\Auth\Events\Failed;

class LogFailedLogin
{
    public function handle(Failed $event): void
    {
        $email = $event->credentials['email'] ?? null;
        $ip = request()->ip();

        $recentFailures = AuditLog::where('action', 'login_failed')
            ->where(function ($query) use ($email, $ip) {
                $query->where('email', $email)
                    ->orWhere('ip_address', $ip);
            })
            ->where('created_at', '>=', now()->subMinutes(15))
            ->count();

        $riskScore = min(100, $recentFailures * 20);

        $riskLabel = match (true) {
            $riskScore >= 80 => 'Élevé',
            $riskScore >= 40 => 'Moyen',
            default => 'Faible',
        };

        AuditLog::create([
            'user_id' => $event->user?->id,
            'email' => $email,
            'action' => 'login_failed',
            'status' => 'failed',
            'reason' => $event->user ? 'Mot de passe incorrect' : 'Utilisateur inexistant',
            'ip_address' => $ip,
            'user_agent' => request()->userAgent(),
            'risk_score' => $riskScore,
            'details' => [
                'device' => request()->header('sec-ch-ua-platform', 'Inconnu'),
                'recent_failures' => $recentFailures,
                'risk_label' => $riskLabel,
            ],
        ]);
    }
}
