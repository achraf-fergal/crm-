<?php

namespace App\Notifications;

use App\Models\Inquiry;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InquiryConfirmed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Inquiry $inquiry
    ) {}

    public function via(object $notifiable): array
    {
        return $this->notificationChannels($notifiable);
    }

    private function notificationChannels(object $notifiable): array
    {
        try {
            if (! Setting::getValue('notifications_enabled', true)) {
                return [];
            }
        } catch (\Throwable $e) {
            return [];
        }

        if (! $notifiable->email) {
            return [];
        }

        $channels = [];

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
        $appointment = $this->inquiry->client?->appointments()
            ->where('property_id', $this->inquiry->property_id)
            ->where('appointment_date', $this->inquiry->preferred_date)
            ->latest()
            ->first();

        $mail = (new MailMessage)
            ->subject('Votre rendez-vous est confirmé')
            ->greeting('Bonjour '.$notifiable->full_name.',');

        if ($this->inquiry->property) {
            $mail->line('Bien : '.$this->inquiry->property->title.' ('.$this->inquiry->property->reference.')');
        }

        if ($this->inquiry->preferred_date) {
            $mail->line('Date : '.$this->inquiry->preferred_date->format('d/m/Y'));
        }

        if ($this->inquiry->preferred_time) {
            $mail->line('Heure : '.substr($this->inquiry->preferred_time, 0, 5));
        }

        if ($this->inquiry->assignedTo) {
            $mail->line('Commercial : '.$this->inquiry->assignedTo->name);
        }

        if ($appointment) {
            $mail->action('Voir le rendez-vous', route('appointments.show', $appointment));
        }

        $mail->line('Nous vous remercions de votre confiance.');

        return $mail;
    }
}
