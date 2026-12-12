<?php

use App\Support\AttributeColumnKey;
use App\Support\PropertyAttributeValueNormalizer;
use App\Support\PropertyCoreAttributeMap;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('properties') || ! Schema::hasColumn('properties', 'dynamic_fields')) {
            return;
        }

        if (Schema::hasTable('property_attributes') && Schema::hasTable('property_attribute_values')) {
            $this->backfillEavValues();
        }

        $this->backfillCoreFields();
    }

    private function backfillEavValues(): void
    {
        DB::table('properties')->select(['id', 'dynamic_fields'])->orderBy('id')->chunkById(250, function ($properties): void {
            foreach ($properties as $property) {
                $legacy = json_decode((string) $property->dynamic_fields, true);
                if (! is_array($legacy)) {
                    continue;
                }

                $grouped = [];
                foreach ($legacy as $heading => $value) {
                    if (! is_string($heading) || trim($heading) === '' || PropertyCoreAttributeMap::field($heading) !== null) {
                        continue;
                    }
                    $key = AttributeColumnKey::fromHeading($heading);
                    $grouped[$key][] = ['heading' => $heading, 'value' => $value];
                }

                foreach ($grouped as $key => $entries) {
                    $attribute = DB::table('property_attributes')->where('column_key', $key)->first();
                    if (! $attribute) {
                        continue;
                    }

                    $options = [];
                    if ($attribute->data_type === 'select' && $attribute->status === 'approved' && (bool) $attribute->is_active) {
                        $options = DB::table('property_attribute_options')
                            ->where('property_attribute_id', $attribute->id)
                            ->where('is_active', true)
                            ->pluck('option_value')
                            ->all();
                    }

                    $normalizedValues = [];
                    $invalid = [];
                    foreach ($entries as $entry) {
                        $normalized = PropertyAttributeValueNormalizer::normalize($attribute->data_type, $entry['value'], $options);
                        if (! $normalized['valid']) {
                            $invalid[] = ['source_header' => $entry['heading'], 'reason' => $normalized['reason']];
                        } else {
                            $normalizedValues[serialize($normalized['value'])] = $normalized['value'];
                        }
                    }

                    $existing = DB::table('property_attribute_values')
                        ->where('property_id', $property->id)
                        ->where('attribute_key', $key)
                        ->first();

                    if ($invalid !== [] || count($normalizedValues) > 1) {
                        Log::warning('Legacy property attribute values remain in dynamic_fields for manual reconciliation.', [
                            'property_id' => $property->id,
                            'attribute_key' => $key,
                            'invalid_values' => $invalid,
                            'conflicting_aliases' => count($normalizedValues) > 1 ? array_column($entries, 'heading') : [],
                        ]);
                        if ($existing) {
                            $this->writeTypedValue((int) $property->id, $key, null, $attribute->data_type, (string) $existing->source_header);
                        }

                        continue;
                    }

                    $this->writeTypedValue(
                        (int) $property->id,
                        $key,
                        $normalizedValues === [] ? null : reset($normalizedValues),
                        $attribute->data_type,
                        (string) $entries[0]['heading'],
                    );
                }
            }
        });
    }

    private function writeTypedValue(int $propertyId, string $key, mixed $value, string $type, string $sourceHeader): void
    {
        $fields = ['value_boolean' => null, 'value_integer' => null, 'value_number' => null, 'value_text' => null];
        if ($value !== null) {
            $column = match ($type) {
                'boolean' => 'value_boolean',
                'integer' => 'value_integer',
                'decimal' => 'value_number',
                default => 'value_text',
            };
            $fields[$column] = $value;
        }

        $query = DB::table('property_attribute_values')
            ->where('property_id', $propertyId)
            ->where('attribute_key', $key);
        $values = [...$fields, 'source_header' => mb_substr($sourceHeader, 0, 255), 'updated_at' => now()];

        if ($query->exists()) {
            $query->update($values);
        } else {
            $query->insert([
                'property_id' => $propertyId,
                'attribute_key' => $key,
                ...$values,
                'created_at' => now(),
            ]);
        }
    }

    private function backfillCoreFields(): void
    {
        $textFields = ['building', 'apartment_number', 't360', 'id_gesimo'];
        $booleanFields = ['has_2d', 'has_3d'];
        $integerFields = ['floor'];
        $available = array_fill_keys(array_filter(
            PropertyCoreAttributeMap::fields(),
            fn (string $field): bool => Schema::hasColumn('properties', $field)
        ), true);

        DB::table('properties')->select(['id', 'dynamic_fields'])->orderBy('id')->chunkById(250, function ($properties) use ($textFields, $booleanFields, $integerFields, $available): void {
            foreach ($properties as $property) {
                $legacy = json_decode((string) $property->dynamic_fields, true);
                if (! is_array($legacy)) {
                    continue;
                }

                $candidates = [];
                foreach ($legacy as $heading => $value) {
                    if (! is_string($heading) || ($field = PropertyCoreAttributeMap::field($heading)) === null || ! isset($available[$field])) {
                        continue;
                    }
                    $type = in_array($field, $textFields, true)
                        ? 'text'
                        : (in_array($field, $booleanFields, true) ? 'boolean' : (in_array($field, $integerFields, true) ? 'integer' : 'decimal'));
                    $normalized = PropertyAttributeValueNormalizer::normalize($type, $value);
                    if (! $normalized['valid']) {
                        Log::warning('Invalid legacy core property value remains in dynamic_fields for manual reconciliation.', [
                            'property_id' => $property->id,
                            'column' => $field,
                            'source_header' => $heading,
                            'reason' => $normalized['reason'],
                        ]);

                        continue;
                    }
                    $candidates[$field][serialize($normalized['value'])] = $normalized['value'];
                }

                foreach ($candidates as $field => $values) {
                    if (count($values) !== 1) {
                        Log::warning('Conflicting normalized legacy core aliases remain in dynamic_fields for manual reconciliation.', [
                            'property_id' => $property->id,
                            'column' => $field,
                        ]);

                        continue;
                    }
                    $value = reset($values);
                    if ($value === null) {
                        continue;
                    }
                    if (in_array($field, $booleanFields, true)) {
                        $value = (int) $value;
                    }

                    DB::table('properties')->where('id', $property->id)->whereNull($field)->update([$field => $value]);
                }
            }
        });
    }

    public function down(): void
    {
        // This migration only normalizes additive typed copies; legacy JSON remains untouched.
    }
};
