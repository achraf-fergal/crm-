<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\Setting;
use App\Notifications\AppointmentReminder;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'Envoie les rappels de rendez-vous (1h avant et la veille)';

    public function handle(): int
    {
        if (! Setting::getValue('notifications_enabled', true)) {
            $this->info('Notifications désactivées dans les paramètres.');

            return self::SUCCESS;
        }

        $this->sendReminder('1h');
        $this->sendReminder('24h');

        return self::SUCCESS;
    }

    protected function sendReminder(string $timing): void
    {
        $target = $timing === '1h'
            ? now()->addHour()
            : now()->addDay();

        $columnFlag = $timing === '1h' ? 'reminder_1h_sent' : 'reminder_24h_sent';

        $appointments = Appointment::whereIn('status', ['Planifié', 'Confirmé'])
            ->whereDate('appointment_date', $target->toDateString())
            ->where($columnFlag, false)
            ->with(['client', 'property', 'user'])
            ->get()
            ->filter(function ($appointment) use ($timing) {

                $appointmentDateTime = Carbon::parse(
                    $appointment->appointment_date->format('Y-m-d').' '.$appointment->start_time
                );

                $diffInMinutes = now()->diffInMinutes($appointmentDateTime, false);

                if ($timing === '1h') {
                    return $diffInMinutes > 0 && $diffInMinutes <= 60;
                }

                return $diffInMinutes > 0 && $diffInMinutes <= 1440;
            });

        foreach ($appointments as $appointment) {

            if (! $appointment->user) {
                continue;
            }

            $appointment->user->notify(new AppointmentReminder($appointment, $timing));

            $appointment->update([$columnFlag => true]);

            $this->info("Rappel {$timing} envoyé pour {$appointment->reference}");
        }
    }
}
