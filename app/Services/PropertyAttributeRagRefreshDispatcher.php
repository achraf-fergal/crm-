<?php

namespace App\Services;

use App\Jobs\RefreshPropertyRagDocument;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeValue;

class PropertyAttributeRagRefreshDispatcher
{
    private const MAX_PROPERTIES_PER_CHANGE = 100;

    public function dispatchProperty(int $propertyId): void
    {
        RefreshPropertyRagDocument::dispatch($propertyId)->onConnection('database')->afterCommit();
    }

    public function dispatchAttribute(PropertyAttribute $attribute): void
    {
        PropertyAttributeValue::query()
            ->where('attribute_key', $attribute->column_key)
            ->orderBy('property_id')
            ->limit(self::MAX_PROPERTIES_PER_CHANGE)
            ->pluck('property_id')
            ->each(fn ($id) => $this->dispatchProperty((int) $id));
    }
}
