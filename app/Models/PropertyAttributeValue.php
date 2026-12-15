<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyAttributeValue extends Model
{
    protected $fillable = [
        'property_id', 'attribute_key', 'value_boolean', 'value_integer',
        'value_number', 'value_text', 'source_header',
    ];

    protected function casts(): array
    {
        return ['value_boolean' => 'boolean', 'value_integer' => 'integer', 'value_number' => 'decimal:6'];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(PropertyAttribute::class, 'attribute_key', 'column_key');
    }

    public function typedValue(): mixed
    {
        return match ($this->attribute?->data_type) {
            'boolean' => $this->value_boolean,
            'integer' => $this->value_integer,
            'decimal' => $this->value_number === null ? null : (float) $this->value_number,
            default => $this->value_text,
        };
    }

    public function displayValue(): mixed
    {
        $value = $this->typedValue();
        $attribute = $this->attribute;

        if ($value === null || $attribute?->data_type !== 'select' || ! $attribute->relationLoaded('options')) {
            return $value;
        }

        $option = $attribute->options->first(fn (PropertyAttributeOption $option): bool =>
            $option->is_active && $option->option_value === (string) $value
        );

        return $option?->option_label ?? $value;
    }
}
