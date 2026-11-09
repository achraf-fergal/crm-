<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\VisitReport;
use App\Notifications\FollowUpReminder;
use Illuminate\Console\Command;

class SendFollowUpReminders extends Command
{
    protected $signature = 'visit-reports:send-follow-up-reminders';

    protected $description = 'Envoie les rappels de relance client du jour';

    public function handle(): int
    {
        if (! Setting::getValue('notifications_enabled', true)) {
            $this->info('Notifications désactivées dans les paramètres.');

            return self::SUCCESS;
        }

        $reports = VisitReport::whereDate('follow_up_date', today())
            ->where('follow_up_reminder_sent', false)
            ->with('appointment.client', 'appointment.user')
            ->get();

        foreach ($reports as $report) {

            $agent = $report->appointment->user ?? null;

            if (! $agent) {
                continue;
            }

            $agent->notify(new FollowUpReminder($report));

            $report->update(['follow_up_reminder_sent' => true]);

            $this->info("Rappel de relance envoyé pour {$report->appointment->client->full_name}");
        }

        return self::SUCCESS;
    }
}
