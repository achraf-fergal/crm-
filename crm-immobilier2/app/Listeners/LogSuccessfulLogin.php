<?php

namespace App\Listeners;

use App\Models\AuditLog;
use App\Models\LoginHistory;
use Illuminate\Auth\Events\Login;
use Jenssegers\Agent\Agent;

class LogSuccessfulLogin
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(Login $event): void
    {

        $agent = new Agent;

        $event->user->update([
            'last_login_at' => now(),
        ]);

        LoginHistory::create([

            'user_id' => $event->user->id,

            'ip_address' => request()->ip(),

            'browser' => $agent->browser(),

            'platform' => $agent->platform(),

            'device' => $agent->device(),

            'status' => 'Active',

            'login_at' => now(),

        ]);

        $risk = AuditLog::riskLevel('login_success');

        AuditLog::create([

            'user_id' => $event->user->id,

            'email' => $event->user->email,

            'action' => 'login_success',

            'status' => 'success',

            'ip_address' => request()->ip(),

            'user_agent' => request()->userAgent(),

            'risk_score' => $risk['score'],

            'details' => [

                'browser' => $agent->browser(),

                'platform' => $agent->platform(),

                'device' => $agent->device(),

                'risk_label' => $risk['label'],

            ],

        ]);
    }
}
