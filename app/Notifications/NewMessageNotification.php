<?php

namespace App\Notifications;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class NewMessageNotification extends Notification
{
    use Queueable;

    public Conversation $conversation;

    public string $body;

    public int $senderId;

    public function __construct(Conversation $conversation, string $body, int $senderId)
    {
        $this->conversation = $conversation;
        $this->body = $body;
        $this->senderId = $senderId;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $sender = User::find($this->senderId);

        return [
            'conversation_id' => $this->conversation->id,
            'sender_id' => $this->senderId,
            'sender_name' => $sender?->name ?? 'Utilisateur',
            'subject' => $this->conversation->subject ?: 'Nouvelle conversation',
            'body' => substr($this->body, 0, 200),
            'type' => 'new_message',
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toDatabase($notifiable));
    }
}
