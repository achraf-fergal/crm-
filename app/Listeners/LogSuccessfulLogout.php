<?php

namespace App\Listeners;

use App\Models\AuditLog;
use App\Models\LoginHistory;
use Illuminate\Auth\Events\Logout;

class LogSuccessfulLogout
{
    /**
     * Handle the event.
     */
    public function handle(Logout $event): void
    {
        if (! $event->user) {
            return;
        }

        $login = LoginHistory::where('user_id', $event->user->id)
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

        $risk = AuditLog::riskLevel('logout');

        AuditLog::create([

            'user_id' => $event->user->id,

            'email' => $event->user->email,

            'action' => 'logout',

            'status' => 'success',

            'ip_address' => request()->ip(),

            'user_agent' => request()->userAgent(),

            'risk_score' => $risk['score'],

            'details' => [
                'user' => $event->user->name,
                'risk_label' => $risk['label'],
            ],

        ]);
    }
}
