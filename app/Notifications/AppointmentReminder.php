<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Appointment $appointment,
        public string $timing // '1h' ou '24h'
    ) {}

    public function via(object $notifiable): array
    {
        return $this->notificationChannels();
    }

    private function notificationChannels(): array
    {
        try {
            if (! Setting::getValue('notifications_enabled', true)) {
                return [];
            }
        } catch (\Throwable $e) {
            return ['database'];
        }

        $channels = ['database'];

        try {
            $emailEnabled = Setting::getValue('email_notifications_enabled', true);
        } catch (\Throwable $e) {
            $emailEnabled = true;
        }

        $mailer = config('mail.default');

        if (
            $emailEnabled
            && in_array($mailer, ['smtp', 'sendmail', 'mailgun', 'postmark', 'ses', 'resend'], true)
        ) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $when = $this->timing === '1h'
            ? 'dans 1 heure'
            : 'demain';

        return (new MailMessage)
            ->subject('Rappel de rendez-vous '.$when)
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line('Vous avez un rendez-vous '.$when.' :')
            ->line('Référence : '.$this->appointment->reference)
            ->line('Client : '.$this->appointment->client->full_name)
            ->line('Bien : '.$this->appointment->property->reference)
            ->line('Date : '.Carbon::parse($this->appointment->appointment_date)->format('d/m/Y').' à '.substr($this->appointment->start_time, 0, 5))
            ->action('Voir le rendez-vous', route('appointments.show', $this->appointment))
            ->line('Merci de votre confiance.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'appointment_reminder',
            'timing' => $this->timing,
            'appointment_id' => $this->appointment->id,
            'reference' => $this->appointment->reference,
            'client_name' => $this->appointment->client->full_name,
            'property_ref' => $this->appointment->property->reference,
            'appointment_date' => $this->appointment->appointment_date,
            'start_time' => $this->appointment->start_time,
            'url' => route('appointments.show', $this->appointment),
        ];
    }
}
