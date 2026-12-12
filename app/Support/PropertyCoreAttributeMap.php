<?php

namespace App\Support;

/** Maps historic Excel headings to fields that already live on properties. */
class PropertyCoreAttributeMap
{
    private const FIELDS = [
        'floor' => ['floor', 'etage', 'niveau', 'niv'],
        'building' => ['immeuble', 'immeble', 'building', 'batiment', 'batiment immeuble'],
        'apartment_number' => ['app', 'appartement', 'numero appartement', 'numero app', 'apartment', 'apartment number'],
        't360' => ['t360'],
        'surface_terrasse' => ['surface terrasse', 'sur ter', 'surface ter', 'sur_ter', 'terrace', 'terrasse'],
        'surface_habitable' => ['surface habitable', 'sur app', 'surface app', 'sur_app'],
        'surface_cadastrale' => ['surface cadastrale', 'sur cad', 'surface cad', 'sur_cad'],
        'has_2d' => ['d2', '2d', 'c2d', 'has 2d'],
        'has_3d' => ['d3', '3d', 'c3d', 'has 3d'],
        'id_gesimo' => ['id gesimo', 'id_gesimo', 'gesimo'],
    ];

    public static function field(string $heading): ?string
    {
        $normalized = AttributeHeadingNormalizer::normalize($heading);
        foreach (self::FIELDS as $field => $aliases) {
            if (in_array($normalized, array_map(AttributeHeadingNormalizer::normalize(...), [$field, ...$aliases]), true)) {
                return $field;
            }
        }

        return null;
    }

    /** @param array<int, string>|null $aliases */
    public static function isCoreDefinition(string $columnName, ?array $aliases = null): bool
    {
        if (self::field($columnName) !== null) {
            return true;
        }
        foreach ($aliases ?? [] as $alias) {
            if (self::field($alias) !== null) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    public static function headings(): array
    {
        return array_values(array_unique(array_merge(...array_values(self::FIELDS))));
    }

    /** @return list<string> */
    public static function fields(): array
    {
        return array_keys(self::FIELDS);
    }
}
