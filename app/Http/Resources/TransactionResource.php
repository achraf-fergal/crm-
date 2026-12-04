<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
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

            'client' => $this->whenLoaded('client', fn () => [
                'id' => $this->client->id,
                'reference' => $this->client->reference,
                'full_name' => $this->client->full_name,
                'status' => $this->client->status,
            ]),

            'property' => $this->whenLoaded('property', fn () => [
                'id' => $this->property->id,
                'reference' => $this->property->reference,
                'title' => $this->property->title,
                'status' => $this->property->propertyStatus ? [
                    'id' => $this->property->propertyStatus->id,
                    'code' => $this->property->propertyStatus->code,
                    'name' => $this->property->propertyStatus->name,
                    'color' => $this->property->propertyStatus->color,
                ] : null,
            ]),

            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),

            'appointment' => $this->whenLoaded('appointment', fn () => [
                'id' => $this->appointment->id,
                'reference' => $this->appointment->reference,
            ]),

            'status' => $this->status,
            'sale_price' => $this->sale_price,
            'reservation_amount' => $this->reservation_amount,

            'contract_signed_at' => $this->contract_signed_at?->format('Y-m-d'),
            'payment_completed_at' => $this->payment_completed_at?->format('Y-m-d'),
            'sold_at' => $this->sold_at?->format('Y-m-d'),

            'notes' => $this->notes,

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
