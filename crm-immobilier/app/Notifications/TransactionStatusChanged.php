<?php

namespace App\Notifications;

use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TransactionStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Transaction $transaction,
        public ?string $previousStatus = null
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
        $statusLabels = [
            'prospect' => 'Prospect',
            'negociation' => 'Négociation',
            'reservation' => 'Réservation',
            'contrat_signe' => 'Contrat signé',
            'paiement' => 'Paiement',
            'vendu' => 'Vendu',
            'annule' => 'Annulé',
        ];

        $previousLabel = $this->previousStatus
            ? ($statusLabels[$this->previousStatus] ?? $this->previousStatus)
            : '—';

        $newLabel = $statusLabels[$this->transaction->status] ?? $this->transaction->status;

        return (new MailMessage)
            ->subject('Changement de statut d\'une transaction')
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line('Le statut d\'une transaction a évolué.')
            ->line('Référence : '.$this->transaction->reference)
            ->line('Client : '.($this->transaction->client->full_name ?? '-'))
            ->line('Bien : '.($this->transaction->property->reference ?? '-'))
            ->line('Ancien statut : '.$previousLabel)
            ->line('Nouveau statut : '.$newLabel)
            ->action('Voir la transaction', route('transactions.show', $this->transaction))
            ->line('Merci de votre confiance.');
    }

    public function toArray(object $notifiable): array
    {
        $statusLabels = [
            'prospect' => 'Prospect',
            'negociation' => 'Négociation',
            'reservation' => 'Réservation',
            'contrat_signe' => 'Contrat signé',
            'paiement' => 'Paiement',
            'vendu' => 'Vendu',
            'annule' => 'Annulé',
        ];

        return [
            'type' => 'transaction_status_changed',
            'transaction_id' => $this->transaction->id,
            'reference' => $this->transaction->reference,
            'client_name' => $this->transaction->client->full_name ?? null,
            'property_ref' => $this->transaction->property->reference ?? null,
            'previous_status' => $this->previousStatus,
            'new_status' => $this->transaction->status,
            'new_status_label' => $statusLabels[$this->transaction->status] ?? $this->transaction->status,
            'url' => route('transactions.show', $this->transaction),
        ];
    }
}
