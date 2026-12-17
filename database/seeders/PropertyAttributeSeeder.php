<?php

namespace Database\Seeders;

use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeValue;
use App\Models\PropertyType;
use App\Support\AttributeColumnKey;
use App\Support\AttributeHeadingNormalizer;
use App\Support\PropertyAttributeValueNormalizer;
use Illuminate\Database\Seeder;
use RuntimeException;

class PropertyAttributeSeeder extends Seeder
{
    /**
     * Seed the default property attributes and copy missing legacy values into EAV storage.
     * Re-running this seeder reapplies definition defaults but preserves existing EAV values.
     */
    public function run(): void
    {
        $definitions = [
            ['name' => 'Ascenseur', 'type' => 'boolean'],
            ['name' => 'Constructible', 'type' => 'boolean'],
            ['name' => 'Façade', 'type' => 'decimal'],
            ['name' => 'Garage', 'type' => 'boolean'],
            ['name' => 'Hauteur plafond', 'type' => 'decimal'],
            ['name' => 'Jardin', 'type' => 'boolean'],
            ['name' => 'Meublé', 'type' => 'boolean'],
            ['name' => 'Nombre de bureaux', 'type' => 'integer'],
            ['name' => 'Nombre de chambres', 'type' => 'integer'],
            ['name' => 'Nombre d’étages', 'type' => 'integer'],
            ['name' => 'Piscine', 'type' => 'boolean', 'aliases' => ['Piscine privée']],
            ['name' => 'Quai de chargement', 'type' => 'boolean'],
            ['name' => 'Réserve', 'type' => 'boolean'],
            ['name' => 'Surface stockage', 'type' => 'decimal'],
            ['name' => 'Type villa', 'type' => 'text'],
            ['name' => 'Vitrine', 'type' => 'boolean'],
            ['name' => 'Vue panoramique', 'type' => 'boolean'],
            ['name' => 'Zone', 'type' => 'text'],
            ['name' => 'Balcon', 'type' => 'boolean'],
            ['name' => 'Nombre de salles de bain', 'type' => 'integer'],
        ];

        $propertyTypeIds = PropertyType::query()->pluck('id')->all();
        $attributesByHeading = collect();

        foreach ($definitions as $definition) {
            $name = $definition['name'];
            $key = AttributeColumnKey::fromHeading($name);
            $existingAttribute = PropertyAttribute::query()->where('column_key', $key)->first();

            if ($existingAttribute
                && $existingAttribute->data_type !== $definition['type']
                && $existingAttribute->values()->exists()) {
                throw new RuntimeException("Cannot change the type of populated property attribute [{$name}].");
            }

            $aliases = array_values(array_unique([
                ...($existingAttribute?->aliases ?? []),
                $name,
                ...($definition['aliases'] ?? []),
            ]));

            $attribute = PropertyAttribute::query()->updateOrCreate(
                ['column_key' => $key],
                [
                    'column_name' => $name,
                    'description' => "Caractéristique du bien : {$name}.",
                    'aliases' => $aliases,
                    'data_type' => $definition['type'],
                    'unit' => null,
                    'is_active' => true,
                    'is_public' => true,
                    'is_filterable' => true,
                    'is_semantic' => true,
                    'is_chatbot_visible' => true,
                    'status' => 'approved',
                ],
            );

            $attribute->propertyTypes()->syncWithoutDetaching($propertyTypeIds);
            foreach ($aliases as $alias) {
                $normalizedHeading = AttributeHeadingNormalizer::normalize($alias);
                $existingMatch = $attributesByHeading->get($normalizedHeading);
                if ($existingMatch && $existingMatch->isNot($attribute)) {
                    throw new RuntimeException("Conflicting seeded property attribute alias [{$alias}].");
                }
                $attributesByHeading->put($normalizedHeading, $attribute);
            }
        }

        $this->seedExistingPropertyValues($attributesByHeading);
    }

    /** @param \Illuminate\Support\Collection<string, PropertyAttribute> $attributesByHeading */
    private function seedExistingPropertyValues($attributesByHeading): void
    {
        Property::query()->chunkById(100, function ($properties) use ($attributesByHeading): void {
            foreach ($properties as $property) {
                foreach ($property->dynamic_fields ?? [] as $heading => $rawValue) {
                    if (! is_string($heading)) {
                        continue;
                    }

                    $attribute = $attributesByHeading->get(AttributeHeadingNormalizer::normalize($heading));
                    if (! $attribute) {
                        continue;
                    }

                    $normalized = PropertyAttributeValueNormalizer::normalize($attribute->data_type, $rawValue);
                    if (! $normalized['valid']) {
                        throw new RuntimeException("Invalid seeded value for property attribute [{$heading}].");
                    }

                    $typedValue = [
                        'value_boolean' => null,
                        'value_integer' => null,
                        'value_number' => null,
                        'value_text' => null,
                    ];

                    if ($normalized['value'] !== null) {
                        $column = match ($attribute->data_type) {
                            'boolean' => 'value_boolean',
                            'integer' => 'value_integer',
                            'decimal' => 'value_number',
                            default => 'value_text',
                        };
                        $typedValue[$column] = $normalized['value'];
                    }

                    PropertyAttributeValue::query()->firstOrCreate(
                        ['property_id' => $property->getKey(), 'attribute_key' => $attribute->column_key],
                        [...$typedValue, 'source_header' => $heading],
                    );
                }
            }
        });
    }
}
