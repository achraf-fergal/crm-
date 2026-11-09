<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VisitReportResource extends JsonResource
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
            'appointment' => $this->whenLoaded('appointment', fn () => [
                'id' => $this->appointment->id,
                'reference' => $this->appointment->reference,
                'client' => $this->appointment->client?->full_name,
                'property' => $this->appointment->property?->reference,
            ]),
            'client_present' => $this->client_present,
            'interest_level' => $this->interest_level,
            'comments' => $this->comments,
            'next_action' => $this->next_action,
            'follow_up_date' => $this->follow_up_date?->format('Y-m-d'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
