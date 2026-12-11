<?php

namespace App\Services;

use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeValue;
use App\Support\AttributeHeadingNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PropertyAttributeValueService
{
    /** Resolve a stable key, label, or approved alias to an attribute. */
    public function resolve(string $heading, bool $approvedOnly = true): ?PropertyAttribute
    {
        $normalized = $this->normalizeHeading($heading);
        $query = PropertyAttribute::query();
        if ($approvedOnly) {
            $query->approved();
        }

        $resolved = null;
        foreach ($query->get() as $attribute) {
            if ($attribute->column_key === $heading
                || $this->normalizeHeading($attribute->column_name) === $normalized
                || collect($attribute->aliases ?? [])->contains(fn ($alias) => is_string($alias) && $this->normalizeHeading($alias) === $normalized)) {
                if ($resolved !== null) {
                    return null;
                }
                $resolved = $attribute;
            }
        }

        return $resolved;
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
            $property->attributeValues()->whereHas('attribute', function ($attributes) use ($property): void {
                $attributes->whereHas('propertyTypes')
                    ->whereDoesntHave('propertyTypes', fn ($types) => $types->where('property_types.id', $property->property_type_id));
            })->delete();

            foreach ($resolved as $key => $item) {
                $attribute = $item['attribute'];
                $value = $item['value'];
                if ($value === null) {
                    $property->attributeValues()->where('attribute_key', $key)->delete();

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
            }
        });
    }

    public function normalizeValue(PropertyAttribute $attribute, mixed $value): mixed
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        return match ($attribute->data_type) {
            'boolean' => $this->boolean($value, $attribute),
            'integer' => $this->integer($value, $attribute),
            'decimal' => $this->decimal($value, $attribute),
            'select' => $this->select($value, $attribute),
            'text' => $this->text($value, $attribute),
            default => throw ValidationException::withMessages(["attributes.{$attribute->column_key}" => 'Type d’attribut non pris en charge.']),
        };
    }

    private function assertApplicable(Property $property, PropertyAttribute $attribute): void
    {
        $typeIds = $attribute->propertyTypes()->pluck('property_types.id');
        if ($typeIds->isNotEmpty() && ! $typeIds->contains((int) $property->property_type_id)) {
            throw ValidationException::withMessages(["attributes.{$attribute->column_key}" => 'Cet attribut ne s’applique pas à ce type de bien.']);
        }
    }

    private function boolean(mixed $value, PropertyAttribute $attribute): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        $normalized = is_string($value) ? mb_strtolower(trim($value)) : $value;
        if (in_array($normalized, [1, '1', 'true', 'yes', 'oui', 'vrai', 'o', 'x', 'نعم'], true)) {
            return true;
        }
        if (in_array($normalized, [0, '0', 'false', 'no', 'non', 'faux', 'لا'], true)) {
            return false;
        }
        throw ValidationException::withMessages(["attributes.{$attribute->column_key}" => 'Valeur booléenne invalide.']);
    }

    private function integer(mixed $value, PropertyAttribute $attribute): int
    {
        $number = $this->parseNumber($value);
        if ($number === null || (float) $number !== (float) (int) $number) {
            throw ValidationException::withMessages(["attributes.{$attribute->column_key}" => 'Un entier valide est requis.']);
        }

        return (int) $number;
    }

    private function decimal(mixed $value, PropertyAttribute $attribute): float
    {
        $number = $this->parseNumber($value);
        if ($number === null) {
            throw ValidationException::withMessages(["attributes.{$attribute->column_key}" => 'Un nombre valide est requis.']);
        }

        return $number;
    }

    private function select(mixed $value, PropertyAttribute $attribute): string
    {
        $text = $this->text($value, $attribute);
        $exists = $attribute->options()->where('is_active', true)->where('option_value', $text)->exists();
        if (! $exists) {
            throw ValidationException::withMessages(["attributes.{$attribute->column_key}" => 'La valeur ne figure pas parmi les choix autorisés.']);
        }

        return $text;
    }

    private function text(mixed $value, PropertyAttribute $attribute): string
    {
        if (! is_scalar($value) || is_bool($value)) {
            throw ValidationException::withMessages(["attributes.{$attribute->column_key}" => 'Une valeur textuelle valide est requise.']);
        }

        return trim((string) $value);
    }

    private function normalizeHeading(string $heading): string
    {
        return AttributeHeadingNormalizer::normalize($heading);
    }

    private function parseNumber(mixed $value): ?float
    {
        if ((is_int($value) || is_float($value)) && is_finite((float) $value)) {
            return (float) $value;
        }
        if (! is_string($value)) {
            return null;
        }
        $number = preg_replace('/[\s\p{Z}]+/u', '', trim($value)) ?? '';
        if (! preg_match('/^[+-]?[0-9.,]+$/', $number)) {
            return null;
        }
        $comma = strrpos($number, ',');
        $dot = strrpos($number, '.');
        if ($comma !== false && $dot !== false) {
            $decimal = $comma > $dot ? ',' : '.';
            $thousands = $decimal === ',' ? '.' : ',';
            $number = str_replace($thousands, '', $number);
            $number = str_replace($decimal, '.', $number);
        } elseif ($comma !== false) {
            if (substr_count($number, ',') === 1) {
                $number = str_replace(',', '.', $number);
            } else {
                $lastComma = strrpos($number, ',');
                $fractionLength = strlen($number) - $lastComma - 1;
                $number = $fractionLength > 0 && $fractionLength <= 6
                    ? str_replace(',', '', substr($number, 0, $lastComma)).'.'.substr($number, $lastComma + 1)
                    : str_replace(',', '', $number);
            }
        } elseif (substr_count($number, '.') > 1) {
            $parts = explode('.', $number);
            $fraction = array_pop($parts);
            $number = strlen($fraction) <= 6 ? implode('', $parts).'.'.$fraction : implode('', $parts).$fraction;
        }

        return is_numeric($number) && is_finite((float) $number) ? (float) $number : null;
    }
}
