<?php

namespace App\Services;

use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeValue;
use App\Support\AttributeHeadingNormalizer;
use App\Support\PropertyCoreAttributeMap;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PropertyAttributeValueService
{
    /** Resolve a stable key, label, or approved alias to an attribute. */
    public function resolve(string $heading, bool $approvedOnly = true): ?PropertyAttribute
    {
        if (PropertyCoreAttributeMap::field($heading) !== null) {
            return null;
        }
        $normalized = $this->normalizeHeading($heading);
        $query = PropertyAttribute::query();
        if ($approvedOnly) {
            $query->approved();
        }

        $resolved = null;
        foreach ($query->get() as $attribute) {
            if (PropertyCoreAttributeMap::isCoreDefinition($attribute->column_name, $attribute->aliases)) {
                continue;
            }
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
            $refreshRag = false;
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
                    $refreshRag = $refreshRag || $attribute->is_semantic || $attribute->is_chatbot_visible;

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
                $refreshRag = $refreshRag || $attribute->is_semantic || $attribute->is_chatbot_visible;
            }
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
        if (is_int($value)) {
            return $value;
        }
        if (is_float($value) && is_finite($value) && floor($value) === $value && abs($value) <= PHP_INT_MAX) {
            return (int) $value;
        }
        if (! is_string($value) || ! preg_match('/^[+-]?\d+$/', trim($value))) {
            throw ValidationException::withMessages(["attributes.{$attribute->column_key}" => 'Un entier valide est requis.']);
        }
        $digits = ltrim(trim($value), '+-0');
        $limit = ltrim((string) PHP_INT_MAX, '0');
        if (strlen($digits) > strlen($limit) || (strlen($digits) === strlen($limit) && strcmp($digits, $limit) > 0)) {
            throw ValidationException::withMessages(["attributes.{$attribute->column_key}" => 'L’entier dépasse la capacité prise en charge.']);
        }

        return (int) $value;
    }

    private function decimal(mixed $value, PropertyAttribute $attribute): string
    {
        if (is_int($value)) {
            $normalized = (string) $value;
        } elseif (is_float($value) && is_finite($value)) {
            $normalized = rtrim(rtrim(number_format($value, 15, '.', ''), '0'), '.');
        } elseif (is_string($value)) {
            $normalized = preg_replace('/[\s\p{Z}]+/u', '', trim($value)) ?? '';
        } else {
            $normalized = '';
        }

        $comma = strrpos($normalized, ',');
        $dot = strrpos($normalized, '.');
        if ($comma !== false && $dot !== false) {
            $decimalSeparator = $comma > $dot ? ',' : '.';
            $thousandsSeparator = $decimalSeparator === ',' ? '.' : ',';
            $normalized = str_replace($thousandsSeparator, '', $normalized);
            $normalized = str_replace($decimalSeparator, '.', $normalized);
        } elseif ($comma !== false || $dot !== false) {
            $separator = $comma !== false ? ',' : '.';
            if (substr_count($normalized, $separator) > 1) {
                $last = strrpos($normalized, $separator);
                $fractionLength = strlen($normalized) - $last - 1;
                $normalized = $fractionLength > 0 && $fractionLength <= 6
                    ? str_replace($separator, '', substr($normalized, 0, $last)).'.'.substr($normalized, $last + 1)
                    : str_replace($separator, '', $normalized);
            } else {
                $normalized = str_replace($separator, '.', $normalized);
            }
        }

        if (! preg_match('/^([+-]?)(\d+)(?:\.(\d+))?$/', $normalized, $parts)) {
            throw ValidationException::withMessages(["attributes.{$attribute->column_key}" => 'Un nombre valide est requis.']);
        }
        $integerDigits = ltrim($parts[2], '0');
        $fractionDigits = rtrim($parts[3] ?? '', '0');
        if (strlen($integerDigits) > 12 || strlen($fractionDigits) > 6) {
            throw ValidationException::withMessages(["attributes.{$attribute->column_key}" => 'Le nombre dépasse la précision autorisée (12 chiffres et 6 décimales).']);
        }

        return ($parts[1] === '-' ? '-' : '').($integerDigits === '' ? '0' : $integerDigits)
            .($fractionDigits === '' ? '' : '.'.$fractionDigits);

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
}
