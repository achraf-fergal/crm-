<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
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
            'label' => $this->label,
            'opening_date' => $this->opening_date?->toIso8601String(),
            'address' => $this->address,
            'city' => $this->city,
            'description' => $this->description,
            'status' => $this->status,

            'phases' => $this->whenLoaded('phases', function () {
                return $this->phases->map(fn ($phase) => [
                    'id' => $phase->id,
                    'name' => $phase->name,
                ]);
            }),

            'agents' => $this->whenLoaded('agents', function () {
                return $this->agents->map(fn ($agent) => [
                    'id' => $agent->id,
                    'name' => $agent->name,
                    'email' => $agent->email,
                ]);
            }),

            'images' => $this->whenLoaded('images', function () {
                return $this->images->map(fn ($image) => [
                    'id' => $image->id,
                    'url' => $image->url,
                    'original_name' => $image->original_name,
                    'is_cover' => $image->is_cover,
                ]);
            }),

            'cover_image' => $this->whenLoaded('coverImage', function () {
                return $this->coverImage ? [
                    'id' => $this->coverImage->id,
                    'url' => $this->coverImage->url,
                    'original_name' => $this->coverImage->original_name,
                ] : null;
            }),

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
