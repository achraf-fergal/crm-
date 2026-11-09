<?php

namespace App\Notifications;

use App\Models\Inquiry;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InquiryReceived extends Notification implements ShouldQueue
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
        $subject = $this->inquiry->subject ?? 'Votre demande';

        $mail = (new MailMessage)
            ->subject('Nous avons bien reçu votre demande')
            ->greeting('Bonjour '.$notifiable->full_name.',')
            ->line('Nous avons bien reçu votre demande.')
            ->line('Sujet : '.$subject);

        if ($this->inquiry->property) {
            $mail->line('Bien : '.$this->inquiry->property->title.' ('.$this->inquiry->property->reference.')');
        }

        if ($this->inquiry->project) {
            $mail->line('Projet : '.$this->inquiry->project->label.' ('.$this->inquiry->project->reference.')');
        }

        if ($this->inquiry->preferred_date) {
            $mail->line('Date souhaitée : '.$this->inquiry->preferred_date->format('d/m/Y'));
        }

        if ($this->inquiry->preferred_time) {
            $mail->line('Heure souhaitée : '.substr($this->inquiry->preferred_time, 0, 5));
        }

        $mail->line('Notre équipe va traiter votre demande dans les plus brefs délais.');

        return $mail;
    }
}
