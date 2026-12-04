<?php

namespace App\Notifications;

use App\Models\Setting;
use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TaskCreated extends Notification
{
    use Queueable;

    public function __construct(public Task $task) {}

    public function via(object $notifiable): array
    {
        try {
            if (! Setting::getValue('notifications_enabled', true)) {
                return [];
            }
        } catch (\Throwable $e) {
            return ['database'];
        }

        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'task_created',
            'task_id' => $this->task->id,
            'task_reference' => $this->task->reference,
            'task_title' => $this->task->title,
            'url' => route('tasks.show', $this->task),
            'message' => 'Nouvelle tâche assignée : '.$this->task->title,
        ];
    }
}
