<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'status_class' => $this->statusClass(),
            'priority' => $this->priority,
            'priority_class' => $this->priorityClass(),
            'due_date' => $this->due_date?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
            'is_overdue' => $this->isOverdue(),
            'assigned_to' => $this->whenLoaded('assignedUser', fn () => [
                'id' => $this->assignedUser->id,
                'name' => $this->assignedUser->name,
            ]),
            'created_by' => $this->whenLoaded('creator', fn () => [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
            ]),
            'linked_to' => $this->when($this->taskable, fn () => [
                'type' => class_basename($this->taskable_type),
                'label' => $this->taskableLabel(),
                'id' => $this->taskable_id,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    /**
     * Build a human label for the linked taskable entity.
     */
    private function taskableLabel(): ?string
    {
        if (! $this->taskable) {
            return null;
        }

        return match (class_basename($this->taskable_type)) {
            'Client' => trim(($this->taskable->first_name ?? '').' '.($this->taskable->last_name ?? '')),
            'Property' => $this->taskable->reference ?? $this->taskable->title ?? null,
            'Transaction' => $this->taskable->reference ?? null,
            'Appointment' => $this->taskable->reference ?? null,
            default => class_basename($this->taskable_type),
        };
    }
}
