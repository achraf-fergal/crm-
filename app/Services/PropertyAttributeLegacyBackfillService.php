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

    /** Move safely normalized legacy values into EAV. Legacy JSON remains intact. */
    public function reconcile(PropertyAttribute $attribute): array
    {
        if ($attribute->status !== 'approved' || ! $attribute->is_active) {
            return ['migrated' => 0, 'unresolved' => 0, 'samples' => []];
        }

        $aliases = $this->normalizedAliases($attribute);
        $aliasOwners = [];
        foreach (PropertyAttribute::query()->where('status', 'approved')->where('is_active', true)->get() as $candidate) {
            foreach ($this->normalizedAliases($candidate) as $alias => $_) {
                $aliasOwners[$alias][$candidate->id] = true;
            }
        }
        $ambiguousAliases = array_fill_keys(array_keys(array_filter($aliasOwners, static fn (array $owners): bool => count($owners) > 1)), true);
        $options = $attribute->data_type === 'select'
            ? $attribute->options()->where('is_active', true)->pluck('option_value')->all()
            : [];
        $migrated = 0;
        $unresolved = 0;
        $samples = [];

        DB::table('properties')->select(['id', 'dynamic_fields'])->orderBy('id')->chunkById(250, function ($properties) use ($attribute, $aliases, $ambiguousAliases, $options, &$migrated, &$unresolved, &$samples): void {
            foreach ($properties as $property) {
                $entries = $this->matchingEntries($property->dynamic_fields, $aliases);
                if ($entries === []) {
                    continue;
                }

                $reason = null;
                $values = [];
                foreach ($entries as $entry) {
                    $normalizedHeading = AttributeHeadingNormalizer::normalize($entry['heading']);
                    if (isset($ambiguousAliases[$normalizedHeading])) {
                        $reason = 'Legacy heading matches multiple approved definitions.';
                        break;
                    }
                    $normalized = PropertyAttributeValueNormalizer::normalize($attribute->data_type, $entry['value'], $options);
                    if (! $normalized['valid']) {
                        $reason = $normalized['reason'] ?? 'Invalid legacy value.';
                        break;
                    }
                    if ($normalized['value'] !== null) {
                        $values[serialize($normalized['value'])] = $normalized['value'];
                    }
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
                if ($values === []) {
                    continue;
                }

                $existing = DB::table('property_attribute_values')
                    ->where('property_id', $property->id)
                    ->where('attribute_key', $attribute->column_key)
                    ->first();
                if ($existing && ($existing->value_text !== null || $existing->value_boolean !== null || $existing->value_integer !== null || $existing->value_number !== null)) {
                    continue;
                }

                $value = reset($values);
                $typed = ['value_boolean' => null, 'value_integer' => null, 'value_number' => null, 'value_text' => null];
                match ($attribute->data_type) {
                    'boolean' => $typed['value_boolean'] = $value,
                    'integer' => $typed['value_integer'] = $value,
                    'decimal' => $typed['value_number'] = $value,
                    'select', 'text' => $typed['value_text'] = $value,
                };
                DB::table('property_attribute_values')->updateOrInsert(
                    ['property_id' => $property->id, 'attribute_key' => $attribute->column_key],
                    [...$typed, 'source_header' => mb_substr((string) $entries[0]['heading'], 0, 255), 'created_at' => $existing?->created_at ?? now(), 'updated_at' => now()],
                );
                $migrated++;
            }
        });

        if ($unresolved > 0) {
            Log::warning('Legacy attribute values need manual reconciliation.', [
                'attribute_key' => $attribute->column_key,
                'unresolved_count' => $unresolved,
                'sample_properties' => $samples,
            ]);
        }

        return ['migrated' => $migrated, 'unresolved' => $unresolved, 'samples' => $samples];
    }

    /** Backwards compatible entry point for callers written for Select-only reconciliation. */
    public function reconcileSelect(PropertyAttribute $attribute): array
    {
        return $attribute->data_type === 'select'
            ? $this->reconcile($attribute)
            : ['migrated' => 0, 'unresolved' => 0, 'samples' => []];
    }

    /** @return array<string, true> */
    private function normalizedAliases(PropertyAttribute $attribute): array
    {
        $aliases = [$attribute->column_key, $attribute->column_name, ...($attribute->aliases ?? [])];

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
