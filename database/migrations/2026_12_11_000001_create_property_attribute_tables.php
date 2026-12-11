<?php

use App\Support\AttributeColumnKey;
use App\Support\PropertyCoreAttributeMap;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_attributes', function (Blueprint $table): void {
            $table->id();
            $table->string('column_key', 120)->unique();
            $table->string('column_name', 255);
            $table->text('description')->nullable();
            $table->json('aliases')->nullable();
            $table->string('data_type', 20)->default('text');
            $table->string('unit', 40)->nullable();
            $table->boolean('is_active')->default(false);
            $table->boolean('is_filterable')->default(false);
            $table->boolean('is_semantic')->default(false);
            $table->boolean('is_chatbot_visible')->default(false);
            $table->string('status', 24)->default('pending_review')->index();
            $table->timestamps();
        });

        Schema::create('property_type_attributes', function (Blueprint $table): void {
            $table->foreignId('property_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_attribute_id')->constrained('property_attributes')->cascadeOnDelete();
            $table->primary(['property_type_id', 'property_attribute_id']);
            $table->index('property_attribute_id', 'property_type_attributes_attribute_index');
        });

        Schema::create('property_attribute_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_attribute_id')->constrained('property_attributes')->cascadeOnDelete();
            $table->string('option_value', 255);
            $table->string('option_label', 255);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['property_attribute_id', 'option_value'], 'property_attribute_options_value_unique');
        });

        Schema::create('property_attribute_values', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('attribute_key', 120);
            $table->foreign('attribute_key')->references('column_key')->on('property_attributes')->cascadeOnDelete();
            $table->boolean('value_boolean')->nullable();
            $table->bigInteger('value_integer')->nullable();
            $table->decimal('value_number', 18, 6)->nullable();
            $table->text('value_text')->nullable();
            $table->string('source_header', 255);
            $table->timestamps();
            $table->unique(['property_id', 'attribute_key'], 'property_attribute_values_property_key_unique');
            $table->index(['attribute_key', 'value_boolean'], 'property_attribute_values_boolean_index');
            $table->index(['attribute_key', 'value_integer'], 'property_attribute_values_integer_index');
            $table->index(['attribute_key', 'value_number'], 'property_attribute_values_number_index');
            $table->index(['attribute_key', 'value_text'], 'property_attribute_values_text_index');
        });

        $this->migrateLegacyFields();
    }

    private function migrateLegacyFields(): void
    {
        if (! Schema::hasTable('property_types') || ! Schema::hasTable('properties')) {
            return;
        }

        $definitions = [];
        foreach (DB::table('property_types')->select(['id', 'fields'])->get() as $type) {
            $fields = json_decode((string) $type->fields, true);
            if (! is_array($fields)) {
                continue;
            }
            foreach ($fields as $label => $typeName) {
                if (! is_string($label) || trim($label) === '') {
                    continue;
                }
                if (PropertyCoreAttributeMap::field($label) !== null) {
                    continue;
                }
                $key = $this->columnKey($label);
                $dataType = in_array($typeName, ['boolean', 'integer', 'decimal', 'text', 'select'], true) ? $typeName : 'text';
                $definitions[$key] ??= ['label' => trim($label), 'aliases' => [], 'type' => $dataType, 'types' => []];
                $definitions[$key]['aliases'][] = trim($label);
                if ($definitions[$key]['type'] !== $dataType) {
                    $definitions[$key]['type'] = 'text';
                }
                $definitions[$key]['types'][] = (int) $type->id;
            }
        }

        foreach (DB::table('properties')->select(['id', 'property_type_id', 'dynamic_fields'])->get() as $property) {
            $values = json_decode((string) $property->dynamic_fields, true);
            if (! is_array($values)) {
                continue;
            }
            foreach ($values as $label => $value) {
                if (! is_string($label) || trim($label) === '') {
                    continue;
                }
                if (PropertyCoreAttributeMap::field($label) !== null) {
                    continue;
                }
                $key = $this->columnKey($label);
                if (! isset($definitions[$key])) {
                    $inferred = is_bool($value) ? 'boolean' : ((is_int($value)) ? 'integer' : ((is_float($value)) ? 'decimal' : 'text'));
                    $definitions[$key] = ['label' => trim($label), 'aliases' => [], 'type' => $inferred, 'types' => []];
                }
                $definitions[$key]['aliases'][] = trim($label);
                $definitions[$key]['types'][] = (int) $property->property_type_id;
            }
        }

        foreach ($definitions as $key => $definition) {
            DB::table('property_attributes')->insertOrIgnore([
                'column_key' => $key,
                'column_name' => $definition['label'],
                'aliases' => json_encode(array_values(array_unique($definition['aliases'] ?: [$definition['label']]))),
                'data_type' => $definition['type'],
                'is_active' => false,
                'is_filterable' => false,
                'is_semantic' => false,
                'is_chatbot_visible' => false,
                'status' => 'pending_review',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $attributeId = DB::table('property_attributes')->where('column_key', $key)->value('id');
            foreach (array_unique($definition['types']) as $typeId) {
                DB::table('property_type_attributes')->insertOrIgnore([
                    'property_type_id' => $typeId,
                    'property_attribute_id' => $attributeId,
                ]);
            }
        }

        $this->backfillCorePropertyFields();

        // Keep dynamic_fields intact; this additive copy supports reconciliation and rollback.
        foreach (DB::table('properties')->select(['id', 'dynamic_fields'])->get() as $property) {
            $values = json_decode((string) $property->dynamic_fields, true);
            if (! is_array($values)) {
                continue;
            }
            $groupedValues = [];
            foreach ($values as $label => $value) {
                if (! is_string($label) || trim($label) === '') {
                    continue;
                }
                if (PropertyCoreAttributeMap::field($label) !== null) {
                    continue;
                }
                $key = $this->columnKey($label);
                $groupedValues[$key][] = ['label' => $label, 'value' => $value];
            }
            foreach ($groupedValues as $key => $entries) {
                $distinctValues = array_unique(array_map(fn ($entry) => serialize($entry['value']), $entries));
                if (count($distinctValues) > 1) {
                    Log::warning('Conflicting legacy property attribute aliases were left in dynamic_fields for reconciliation.', [
                        'property_id' => $property->id,
                        'attribute_key' => $key,
                        'source_headers' => array_column($entries, 'label'),
                    ]);

                    continue;
                }
                $label = $entries[0]['label'];
                $value = $entries[0]['value'];
                $attribute = DB::table('property_attributes')->where('column_key', $key)->first();
                if (! $attribute || DB::table('property_attribute_values')->where('property_id', $property->id)->where('attribute_key', $key)->exists()) {
                    continue;
                }
                $fields = ['value_boolean' => null, 'value_integer' => null, 'value_number' => null, 'value_text' => null];
                if ($value !== null) {
                    switch ($attribute->data_type) {
                        case 'boolean':
                            if (is_bool($value) || in_array($value, [0, 1, '0', '1'], true)) {
                                $fields['value_boolean'] = (int) (bool) $value;
                            } else {
                                $fields['value_text'] = (string) $value;
                            }
                            break;
                        case 'integer':
                            if (is_numeric($value) && (float) $value === (float) (int) $value) {
                                $fields['value_integer'] = (int) $value;
                            } else {
                                $fields['value_text'] = is_scalar($value) ? (string) $value : json_encode($value);
                            }
                            break;
                        case 'decimal':
                            if (is_numeric($value)) {
                                $fields['value_number'] = $value;
                            } else {
                                $fields['value_text'] = is_scalar($value) ? (string) $value : json_encode($value);
                            }
                            break;
                        default:
                            $fields['value_text'] = is_scalar($value) ? (string) $value : json_encode($value);
                    }
                }
                DB::table('property_attribute_values')->insert([
                    'property_id' => $property->id,
                    'attribute_key' => $key,
                    ...$fields,
                    'source_header' => $label,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function backfillCorePropertyFields(): void
    {
        $coreColumns = [
            'floor', 'surface_terrasse', 'surface_habitable', 'surface_cadastrale',
            'has_2d', 'has_3d', 'id_gesimo',
        ];
        $available = array_fill_keys(array_filter($coreColumns, fn ($column) => Schema::hasColumn('properties', $column)), true);

        foreach (DB::table('properties')->select(['id', 'dynamic_fields'])->get() as $property) {
            $legacy = json_decode((string) $property->dynamic_fields, true);
            if (! is_array($legacy)) {
                continue;
            }
            $candidates = [];
            foreach ($legacy as $label => $value) {
                if (! is_string($label) || $value === null || $value === '' || ($column = PropertyCoreAttributeMap::field($label)) === null || ! isset($available[$column])) {
                    continue;
                }
                $normalized = $this->normalizeCoreValue($column, $value);
                if ($normalized !== null) {
                    $candidates[$column][json_encode($normalized)] = $normalized;
                }
            }
            $updates = [];
            foreach ($candidates as $column => $values) {
                // Conflicting legacy aliases are left untouched for manual reconciliation.
                if (count($values) === 1) {
                    $updates[$column] = reset($values);
                }
            }
            if ($updates !== []) {
                $query = DB::table('properties')->where('id', $property->id);
                foreach (array_keys($updates) as $column) {
                    $query->whereNull($column);
                }
                $query->update($updates);
            }
        }
    }

    private function normalizeCoreValue(string $column, mixed $value): mixed
    {
        if (in_array($column, ['has_2d', 'has_3d'], true)) {
            if (is_bool($value) || in_array($value, [0, 1, '0', '1'], true)) {
                return (int) (bool) $value;
            }
            $normalized = mb_strtolower(trim((string) $value));
            if (in_array($normalized, ['yes', 'oui', 'true', 'vrai', 'x', 'y', 'o'], true)) {
                return 1;
            }
            if (in_array($normalized, ['no', 'non', 'false', 'faux', 'n'], true)) {
                return 0;
            }

            return null;
        }
        if ($column === 'id_gesimo') {
            return is_scalar($value) ? trim((string) $value) : null;
        }
        if (! is_numeric($value)) {
            return null;
        }
        if ($column === 'floor') {
            return (float) $value === (float) (int) $value ? (int) $value : null;
        }

        return (float) $value;
    }

    private function columnKey(string $label): string
    {
        return AttributeColumnKey::fromHeading($label);
    }

    public function down(): void
    {
        // Rollback drops all EAV definitions and values entered after migration; restore a backup or export them first.
        Schema::dropIfExists('property_attribute_values');
        Schema::dropIfExists('property_attribute_options');
        Schema::dropIfExists('property_type_attributes');
        Schema::dropIfExists('property_attributes');
    }
};
