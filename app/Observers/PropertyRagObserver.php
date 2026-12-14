<?php

namespace App\Observers;

use App\Jobs\RefreshPropertyRagDocument;
use App\Models\Property;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class PropertyRagObserver implements ShouldHandleEventsAfterCommit
{
    private const RELEVANT_FIELDS = [
        'reference', 'title', 'description', 'phase_id', 'property_type_id', 'property_status_id',
        'is_published', 'published_at', 'floor', 'surface_habitable', 'surface_terrasse',
        'surface_cadastrale', 'has_2d', 'has_3d', 'id_gesimo', 'dynamic_fields',
    ];

    public function created(Property $property): void
    {
        $this->refresh($property);
    }

    public function updated(Property $property): void
    {
        if ($property->wasChanged(self::RELEVANT_FIELDS)) {
            $this->refresh($property);
        }
    }

    public function deleted(Property $property): void
    {
        $this->refresh($property);
    }

    private function refresh(Property $property): void
    {
        RefreshPropertyRagDocument::dispatch((int) $property->getKey())->onConnection('database')->afterCommit();
    }
}
