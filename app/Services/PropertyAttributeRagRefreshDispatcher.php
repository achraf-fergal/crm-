<?php

namespace App\Services;

use App\Jobs\RefreshPropertyRagDocument;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeValue;
use App\Jobs\RefreshPropertyAttributeRagDocuments;

class PropertyAttributeRagRefreshDispatcher
{
    public function dispatchProperty(int $propertyId): void
    {
        RefreshPropertyRagDocument::dispatch($propertyId)->onConnection('database')->afterCommit();
    }

    public function dispatchAttribute(PropertyAttribute $attribute): void
    {
        if (PropertyAttributeValue::query()->where('attribute_key', $attribute->column_key)->exists()) {
            RefreshPropertyAttributeRagDocuments::dispatch($attribute->column_key)
                ->onConnection('database')->afterCommit();
        }
    }
}
