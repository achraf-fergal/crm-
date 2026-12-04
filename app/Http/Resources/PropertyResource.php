<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyResource extends JsonResource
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
            'surface' => $this->surface,
            'price' => $this->price,
            'status' => $this->relationLoaded('propertyStatus') && $this->propertyStatus ? [
                'id' => $this->propertyStatus->id,
                'code' => $this->propertyStatus->code,
                'name' => $this->propertyStatus->name,
                'color' => $this->propertyStatus->color,
            ] : null,
            'dynamic_fields' => $this->dynamic_fields,

            'phase' => $this->whenLoaded('phase', function () {
                return [
                    'id' => $this->phase->id,
                    'name' => $this->phase->name,
                    'project' => $this->phase->relationLoaded('project') ? [
                        'id' => $this->phase->project->id,
                        'label' => $this->phase->project->label,
                    ] : null,
                ];
            }),

            'property_type' => $this->whenLoaded('propertyType', fn () => [
                'id' => $this->propertyType->id,
                'name' => $this->propertyType->name,
            ]),

            'images' => $this->whenLoaded('images', function () {
                return $this->images->map(fn ($image) => [
                    'id' => $image->id,
                    'url' => $image->url,
                    'original_name' => $image->original_name,
                    'is_cover' => $image->is_cover,
                    'sort_order' => $image->sort_order,
                ]);
            }),

            'cover_image' => $this->whenLoaded('coverImage', fn () => [
                'id' => $this->coverImage->id,
                'url' => $this->coverImage->url,
                'original_name' => $this->coverImage->original_name,
            ]),

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
