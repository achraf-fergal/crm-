<?php

namespace App\Services;

use App\Models\PropertyAttribute;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class PropertyAttributeReviewContextStore
{
    public const CACHE_KEY_PREFIX = 'property_attribute_review_context:';

    private const TTL_MINUTES = 30;

    /** Format a sample value for cache storage.
     * - true => "true"
     * - false => "false"
     * - zero => "0"
     * - numeric values preserve their useful string representation
     * - text is truncated to 120 characters
     * - null is excluded by the scalar filter in put()
     */
    private static function formatSampleValue($value): string
    {
        if ($value === true) {
            return 'true';
        }
        if ($value === false) {
            return 'false';
        }
        if ($value === 0 || $value === '0') {
            return '0';
        }
        if (is_numeric($value)) {
            return (string) $value;
        }
        if (is_string($value)) {
            return strlen($value) > 120 ? substr($value, 0, 120) : $value;
        }

        return (string) $value;
    }

    /** @param list<mixed> $sampleValues */

    /** @param list<mixed> $sampleValues */
    public function put(PropertyAttribute $attribute, int $rowCount, array $sampleValues): void
    {
        $samples = collect($sampleValues)
            ->filter(fn ($value): bool => is_scalar($value))
            ->take(3)
            ->map(fn ($value): string => self::formatSampleValue($value))
            ->values()
            ->all();

        Cache::store('database')->put($this->key($attribute->getKey()), [
            'id' => (int) $attribute->getKey(),
            'column_name' => (string) $attribute->column_name,
            'row_count' => max(0, $rowCount),
            'sample_values' => $samples,
        ], now()->addMinutes(self::TTL_MINUTES));
    }

    /** @param Collection<int, PropertyAttribute> $attributes
     * @return Collection<int, array<string, mixed>>
     */
    public function forAttributes(Collection $attributes): Collection
    {
        return $attributes
            ->filter(fn (PropertyAttribute $attribute): bool => $attribute->status === 'pending_review')
            ->mapWithKeys(function (PropertyAttribute $attribute): array {
                $context = Cache::store('database')->get($this->key($attribute->getKey()));

                return is_array($context) && (int) ($context['id'] ?? 0) === (int) $attribute->getKey()
                    ? [(int) $attribute->getKey() => $context]
                    : [];
            });
    }

    public function forget(PropertyAttribute|int $attribute): void
    {
        $id = $attribute instanceof PropertyAttribute ? $attribute->getKey() : $attribute;
        Cache::store('database')->forget($this->key($id));
    }

    private function key(int|string $id): string
    {
        return self::CACHE_KEY_PREFIX.$id;
    }
}
