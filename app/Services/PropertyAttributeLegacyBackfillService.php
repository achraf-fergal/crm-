<?php

namespace App\Services;

use App\Models\PropertyAttribute;
use App\Support\AttributeHeadingNormalizer;
use App\Support\PropertyAttributeValueNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Reconciles approved legacy JSON values after an administrator approves a definition. */
class PropertyAttributeLegacyBackfillService
{
    /** @return list<string> */
    public function suggestedSelectOptions(PropertyAttribute $attribute): array
    {
        return $this->suggestedSelectOptionsFor([$attribute])[$attribute->id] ?? [];
    }

    /** @param iterable<PropertyAttribute> $attributes
     * @return array<int, list<string>>
     */
    public function suggestedSelectOptionsFor(iterable $attributes): array
    {
        $attributeIdsByAlias = [];
        $suggestionsByAttribute = [];
        foreach ($attributes as $attribute) {
            $suggestionsByAttribute[$attribute->id] = [];
            foreach ($this->normalizedAliases($attribute) as $alias => $_) {
                $attributeIdsByAlias[$alias][] = $attribute->id;
            }
        }

        if ($attributeIdsByAlias === []) {
            return [];
        }

        DB::table('properties')->select(['id', 'dynamic_fields'])->orderBy('id')->chunkById(250, function ($properties) use ($attributeIdsByAlias, &$suggestionsByAttribute): void {
            foreach ($properties as $property) {
                $legacy = is_string($property->dynamic_fields) ? json_decode($property->dynamic_fields, true) : $property->dynamic_fields;
                if (! is_array($legacy)) {
                    continue;
                }
                foreach ($legacy as $heading => $value) {
                    if (! is_string($heading) || ! is_scalar($value) || is_bool($value)) {
                        continue;
                    }
                    $normalizedHeading = AttributeHeadingNormalizer::normalize($heading);
                    foreach ($attributeIdsByAlias[$normalizedHeading] ?? [] as $attributeId) {
                        $value = trim((string) $value);
                        if ($value !== '') {
                            $suggestionsByAttribute[$attributeId][$value] = true;
                        }
                    }
                }
            }
        });

        foreach ($suggestionsByAttribute as $attributeId => $suggestions) {
            $suggestionsByAttribute[$attributeId] = array_keys($suggestions);
        }

        return $suggestionsByAttribute;
    }

    /**
     * Move values matching approved Select options into EAV. Legacy JSON is retained for recovery.
     *
     * @return array{migrated: int, unresolved: int, samples: list<array{property_id:int, reason:string}>}
     */
    public function reconcileSelect(PropertyAttribute $attribute): array
    {
        if ($attribute->data_type !== 'select' || $attribute->status !== 'approved' || ! $attribute->is_active) {
            return ['migrated' => 0, 'unresolved' => 0, 'samples' => []];
        }

        $aliases = $this->normalizedAliases($attribute);
        $options = $attribute->options()->where('is_active', true)->pluck('option_value')->all();
        $migrated = 0;
        $unresolved = 0;
        $samples = [];

        DB::table('properties')->select(['id', 'dynamic_fields'])->orderBy('id')->chunkById(250, function ($properties) use ($attribute, $aliases, $options, &$migrated, &$unresolved, &$samples): void {
            foreach ($properties as $property) {
                $entries = $this->matchingEntries($property->dynamic_fields, $aliases);
                if ($entries === []) {
                    continue;
                }

                $values = [];
                $reason = null;
                foreach ($entries as $entry) {
                    $normalized = PropertyAttributeValueNormalizer::normalize('select', $entry['value'], $options);
                    if (! $normalized['valid']) {
                        $reason = $normalized['reason'] ?? 'Invalid legacy Select value.';
                        break;
                    }
                    $values[serialize($normalized['value'])] = $normalized['value'];
                }
                if ($reason === null && count($values) > 1) {
                    $reason = 'Conflicting legacy aliases have different values.';
                }
                if ($reason !== null) {
                    $unresolved++;
                    if (count($samples) < 20) {
                        $samples[] = ['property_id' => (int) $property->id, 'reason' => $reason];
                    }

                    continue;
                }

                $existing = DB::table('property_attribute_values')
                    ->where('property_id', $property->id)
                    ->where('attribute_key', $attribute->column_key)
                    ->first();
                if ($existing && ($existing->value_text !== null || $existing->value_boolean !== null || $existing->value_integer !== null || $existing->value_number !== null)) {
                    continue;
                }

                DB::table('property_attribute_values')->updateOrInsert(
                    ['property_id' => $property->id, 'attribute_key' => $attribute->column_key],
                    [
                        'value_boolean' => null,
                        'value_integer' => null,
                        'value_number' => null,
                        'value_text' => $values === [] ? null : reset($values),
                        'source_header' => mb_substr((string) $entries[0]['heading'], 0, 255),
                        'created_at' => $existing?->created_at ?? now(),
                        'updated_at' => now(),
                    ]
                );
                $migrated++;
            }
        });

        if ($unresolved > 0) {
            Log::warning('Legacy Select attribute values need manual reconciliation.', [
                'attribute_key' => $attribute->column_key,
                'unresolved_count' => $unresolved,
                'sample_properties' => $samples,
            ]);
        }

        return ['migrated' => $migrated, 'unresolved' => $unresolved, 'samples' => $samples];
    }

    /** @return array<string, true> */
    private function normalizedAliases(PropertyAttribute $attribute): array
    {
        $aliases = [$attribute->column_name, ...($attribute->aliases ?? [])];

        return array_fill_keys(array_filter(array_map(
            static fn ($alias): string => is_string($alias) ? AttributeHeadingNormalizer::normalize($alias) : '',
            $aliases,
        )), true);
    }

    /** @param array<string, true> $aliases
     * @return list<array{heading:string, value:mixed}>
     */
    private function matchingEntries(mixed $json, array $aliases): array
    {
        $legacy = is_string($json) ? json_decode($json, true) : $json;
        if (! is_array($legacy)) {
            return [];
        }
        $entries = [];
        foreach ($legacy as $heading => $value) {
            if (is_string($heading) && isset($aliases[AttributeHeadingNormalizer::normalize($heading)])) {
                $entries[] = ['heading' => $heading, 'value' => $value];
            }
        }

        return $entries;
    }
}
