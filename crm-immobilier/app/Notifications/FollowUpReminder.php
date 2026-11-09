<?php

namespace App\Notifications;

use App\Models\Setting;
use App\Models\VisitReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FollowUpReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public VisitReport $visitReport
    ) {}

    public function via(object $notifiable): array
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
        $client = $this->visitReport->appointment->client;

        return (new MailMessage)
            ->subject('Relance client à faire aujourd\'hui')
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line('Une relance client est prévue aujourd\'hui :')
            ->line('Client : '.$client->full_name)
            ->line('Niveau d\'intérêt : '.$this->visitReport->interest_level)
            ->line('Action prévue : '.($this->visitReport->next_action ?: 'Non précisée'))
            ->action('Voir le compte rendu', route('visit-reports.show', $this->visitReport))
            ->line('Merci de votre confiance.');
    }

    public function toArray(object $notifiable): array
    {
        $client = $this->visitReport->appointment->client;

        return [
            'type' => 'follow_up_reminder',
            'visit_report_id' => $this->visitReport->id,
            'client_name' => $client->full_name,
            'interest_level' => $this->visitReport->interest_level,
            'next_action' => $this->visitReport->next_action,
            'follow_up_date' => $this->visitReport->follow_up_date,
            'url' => route('visit-reports.show', $this->visitReport),
        ];
    }
}
