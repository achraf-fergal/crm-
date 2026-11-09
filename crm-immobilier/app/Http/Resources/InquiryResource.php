<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InquiryResource extends JsonResource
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
            'inquiry_type' => $this->inquiry_type,
            'subject' => $this->subject,
            'message' => $this->message,
            'status' => $this->status,
            'client' => $this->whenLoaded('client', fn () => [
                'id' => $this->client->id,
                'reference' => $this->client->reference,
                'full_name' => $this->client->full_name,
                'phone' => $this->client->phone,
                'email' => $this->client->email,
            ]),
            'property' => $this->whenLoaded('property', fn () => [
                'id' => $this->property->id,
                'reference' => $this->property->reference,
                'title' => $this->property->title,
            ]),
            'project' => $this->whenLoaded('project', fn () => [
                'id' => $this->project->id,
                'reference' => $this->project->reference,
                'label' => $this->project->label,
            ]),
            'assigned_to' => $this->assigned_to,
            'assigned_to_name' => $this->whenLoaded('assignedTo', fn () => $this->assignedTo->name),
            'preferred_date' => $this->preferred_date?->format('Y-m-d'),
            'preferred_time' => $this->preferred_time,
            'proposed_date' => $this->proposed_date?->format('Y-m-d'),
            'proposed_time' => $this->proposed_time,
            'notes' => $this->notes,
            'processed_at' => $this->processed_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
