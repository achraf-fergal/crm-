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

    /**
     * Backward-compatible resolver for existing EAV save callers.
     *
     * Returns a PropertyAttribute model or null.
     */
    public function resolve(
        string $heading,
        bool $approvedOnly = true
    ): ?PropertyAttribute {
        $matches = $this->matchingAttributes($heading);

        if (count($matches) !== 1) {
            return null;
        }

        $attribute = $matches[0];

        if (
            $approvedOnly
            && (
                $attribute->status !== 'approved'
                || ! $attribute->is_active
            )
        ) {
            return null;
        }

        return $attribute;
    }

    /**
     * Status-aware resolver for Excel headers.
     *
     * @return array{
     *     status: string,
     *     attribute: ?PropertyAttribute
     * }
     */
    public function resolveStatusAware(string $heading): array
    {
        $matches = $this->matchingAttributes($heading);

        if (count($matches) > 1) {
            return [
                'status' => self::AMBIGUOUS,
                'attribute' => null,
            ];
        }

        if ($matches === []) {
            return [
                'status' => self::NOT_FOUND,
                'attribute' => null,
            ];
        }

        $attribute = $matches[0];

        $isAvailable = $attribute->status === 'approved'
            && (bool) $attribute->is_active;

        return [
            'status' => $isAvailable
                ? self::RESOLVED
                : self::BLOCKED,
            'attribute' => $attribute,
        ];
    }

    /**
     * Find matching definitions across all statuses.
     *
     * A stable column_key takes precedence over display names
     * and aliases. This is important for feature.column_key imports.
     *
     * @return list<PropertyAttribute>
     */
    private function matchingAttributes(string $heading): array
    {
        if (PropertyCoreAttributeMap::field($heading) !== null) {
            return [];
        }

        // Exact stable key has deterministic identity.
        $exactKey = PropertyAttribute::query()
            ->where('column_key', $heading)
            ->first();

        if ($exactKey !== null) {
            return [$exactKey];
        }

        $normalized = $this->normalizeHeading($heading);

        return PropertyAttribute::query()
            ->get()
            ->filter(function (
                PropertyAttribute $attribute
            ) use ($normalized): bool {
                if (
                    PropertyCoreAttributeMap::isCoreDefinition(
                        $attribute->column_name,
                        $attribute->aliases
                    )
                ) {
                    return false;
                }

                if (
                    $this->normalizeHeading($attribute->column_name)
                    === $normalized
                ) {
                    return true;
                }

                return collect($attribute->aliases ?? [])
                    ->contains(
                        fn ($alias): bool => is_string($alias)
                            && $this->normalizeHeading($alias) === $normalized
                    );
            })
            ->values()
            ->all();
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
