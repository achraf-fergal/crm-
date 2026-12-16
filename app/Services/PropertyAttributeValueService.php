<?php

namespace App\Services;

use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeValue;
use App\Support\AttributeHeadingNormalizer;
use App\Support\PropertyAttributeValueNormalizer;
use App\Support\PropertyCoreAttributeMap;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PropertyAttributeValueService
{
    /** Status of a resolution result. */
    public const RESOLVED = 'resolved';

    public const NOT_FOUND = 'not_found';

    public const BLOCKED = 'blocked';

    public const AMBIGUOUS = 'ambiguous';

    /** Resolve a stable key, label, or approved alias to an attribute. */
    public function resolve(string $heading, bool $approvedOnly = true): array
    {
        $result = [
            'status' => self::NOT_FOUND,
            'attribute' => null,
        ];

        if (PropertyCoreAttributeMap::field($heading) !== null) {
            $result['status'] = self::NOT_FOUND;

            return $result;
        }

        $normalized = $this->normalizeHeading($heading);
        $query = PropertyAttribute::query();
        if ($approvedOnly) {
            $query->approved();
        }

        $resolved = null;
        $matchCount = 0;
        $blockedAttribute = null;
        foreach ($query->get() as $attribute) {
            if (PropertyCoreAttributeMap::isCoreDefinition($attribute->column_name, $attribute->aliases)) {
                continue;
            }
            $matched = false;
            if ($attribute->column_key === $heading) {
                $matched = true;
            }
            if ($this->normalizeHeading($attribute->column_name) === $normalized) {
                $matched = true;
            }
            if (collect($attribute->aliases ?? [])->contains(fn ($alias) => is_string($alias) && $this->normalizeHeading($alias) === $normalized)) {
                $matched = true;
            }
            if ($matched) {
                $matchCount++;
                if ($resolved !== null) {
                    // Multiple matches - ambiguous
                    $result['status'] = self::AMBIGUOUS;
                    $result['attribute'] = null;

                    return $result;
                }
                $resolved = $attribute;
            }
        }

        if ($matchCount > 1) {
            // This case is already handled above, but just in case
            $result['status'] = self::AMBIGUOUS;
            $result['attribute'] = null;

            return $result;
        }

        if ($resolved !== null) {
            // Check if attribute is blocked (not approved or inactive)
            if ($approvedOnly && ($resolved->status !== 'approved' || ! $resolved->is_active)) {
                $result['status'] = self::BLOCKED;
                $result['attribute'] = $resolved;

                return $result;
            }
            $result['status'] = self::RESOLVED;
            $result['attribute'] = $resolved;

            return $result;
        }

        // Check if there's a blocked attribute (exists but not approved/active)
        $blockedQuery = PropertyAttribute::query();
        if ($approvedOnly) {
            $blockedQuery->where(function ($q) {
                $q->where('status', '!=', 'approved')->orWhere('is_active', false);
            });
        }
        foreach ($blockedQuery->get() as $attribute) {
            if ($attribute->column_key === $heading
                || $this->normalizeHeading($attribute->column_name) === $normalized
                || collect($attribute->aliases ?? [])->contains(fn ($alias) => is_string($alias) && $this->normalizeHeading($alias) === $normalized)) {
                $result['status'] = self::BLOCKED;
                $result['attribute'] = $attribute;

                return $result;
            }
        }

        $result['status'] = self::NOT_FOUND;
        $result['attribute'] = null;

        return $result;
    }

    /** @param array<string, mixed> $values keyed by canonical attribute key or approved alias */
    public function save(Property $property, array $values, array $sourceHeaders = []): void
    {
        $resolved = [];
        foreach ($values as $heading => $value) {
            if (! is_string($heading)) {
                throw ValidationException::withMessages(['attributes' => 'Les clés d’attribut doivent être des identifiants.']);
            }
            $attribute = $this->resolve($heading);
            if (! $attribute) {
                throw ValidationException::withMessages(["attributes.{$heading}" => 'Attribut inconnu ou non approuvé.']);
            }
            if (array_key_exists($attribute->column_key, $resolved)) {
                throw ValidationException::withMessages(["attributes.{$heading}" => 'Plusieurs colonnes correspondent au même attribut.']);
            }
            $this->assertApplicable($property, $attribute);
            $resolved[$attribute->column_key] = [
                'attribute' => $attribute,
                'value' => $this->normalizeValue($attribute, $value),
                'source_header' => $sourceHeaders[$heading] ?? $sourceHeaders[$attribute->column_key] ?? $heading,
            ];
        }

        DB::transaction(function () use ($property, $resolved): void {
            $refreshRag = false;
            $removedSemanticValues = $property->attributeValues()
                ->whereHas('attribute', function ($attributes) use ($property): void {
                    $attributes->whereHas('propertyTypes')
                        ->whereDoesntHave('propertyTypes', fn ($types) => $types->where('property_types.id', $property->property_type_id))
                        ->where('is_public', true)->where('is_semantic', true)->where('is_chatbot_visible', true);
                })
                ->where(function ($values): void {
                    $values->whereNotNull('value_boolean')->orWhereNotNull('value_integer')
                        ->orWhereNotNull('value_number')->orWhereNotNull('value_text');
                })->exists();
            $property->attributeValues()->whereHas('attribute', function ($attributes) use ($property): void {
                $attributes->whereHas('propertyTypes')
                    ->whereDoesntHave('propertyTypes', fn ($types) => $types->where('property_types.id', $property->property_type_id));
            })->delete();

            foreach ($resolved as $key => $item) {
                $attribute = $item['attribute'];
                $value = $item['value'];
                if ($value === null) {
                    PropertyAttributeValue::query()->updateOrCreate(
                        ['property_id' => $property->getKey(), 'attribute_key' => $key],
                        ['value_boolean' => null, 'value_integer' => null, 'value_number' => null, 'value_text' => null,
                            'source_header' => mb_substr((string) $item['source_header'], 0, 255)],
                    );
                    $refreshRag = $refreshRag || ($attribute->is_public && $attribute->is_semantic && $attribute->is_chatbot_visible);

                    continue;
                }
                $typed = ['value_boolean' => null, 'value_integer' => null, 'value_number' => null, 'value_text' => null];
                match ($attribute->data_type) {
                    'boolean' => $typed['value_boolean'] = $value,
                    'integer' => $typed['value_integer'] = $value,
                    'decimal' => $typed['value_number'] = $value,
                    default => $typed['value_text'] = $value,
                };
                PropertyAttributeValue::query()->updateOrCreate(
                    ['property_id' => $property->getKey(), 'attribute_key' => $key],
                    [...$typed, 'source_header' => mb_substr((string) $item['source_header'], 0, 255)],
                );
                $refreshRag = $refreshRag || ($attribute->is_public && $attribute->is_semantic && $attribute->is_chatbot_visible);
            }
            $refreshRag = $refreshRag || $removedSemanticValues;
            if ($refreshRag) {
                app(PropertyAttributeRagRefreshDispatcher::class)->dispatchProperty((int) $property->getKey());
            }
        });
    }

    /** Empty input normalizes to an explicit all-null EAV row, suppressing legacy JSON fallback for that key. */
    public function normalizeValue(PropertyAttribute $attribute, mixed $value): mixed
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        $options = $attribute->data_type === 'select'
            ? $attribute->options()->where('is_active', true)->pluck('option_value')->all()
            : [];
        $normalized = PropertyAttributeValueNormalizer::normalize($attribute->data_type, $value, $options);

        if (! $normalized['valid']) {
            throw ValidationException::withMessages(["attributes.{$attribute->column_key}" => match ($attribute->data_type) {
                'boolean' => 'Valeur booléenne invalide.',
                'integer' => 'Un entier valide est requis.',
                'decimal' => 'Un nombre valide dans la précision autorisée est requis.',
                'select' => 'La valeur ne figure pas parmi les choix autorisés.',
                default => 'Une valeur textuelle valide est requise.',
            }]);
        }

        return $normalized['value'];
    }

    private function assertApplicable(Property $property, PropertyAttribute $attribute): void
    {
        $typeIds = $attribute->propertyTypes()->pluck('property_types.id');
        if ($typeIds->isNotEmpty() && ! $typeIds->contains((int) $property->property_type_id)) {
            throw ValidationException::withMessages(["attributes.{$attribute->column_key}" => 'Cet attribut ne s’applique pas à ce type de bien.']);
        }
    }

    private function normalizeHeading(string $heading): string
    {
        return AttributeHeadingNormalizer::normalize($heading);
    }
}
