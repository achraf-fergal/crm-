<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PropertyAttribute extends Model
{
    protected $fillable = [
        'column_key', 'column_name', 'description', 'aliases', 'data_type', 'unit',
        'is_active', 'is_public', 'is_filterable', 'is_semantic', 'is_chatbot_visible', 'status',
    ];

    protected function casts(): array
    {
        return [
            'aliases' => 'array',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'is_filterable' => 'boolean',
            'is_semantic' => 'boolean',
            'is_chatbot_visible' => 'boolean',
        ];
    }

    public function values(): HasMany
    {
        return $this->hasMany(PropertyAttributeValue::class, 'attribute_key', 'column_key');
    }

    public function options(): HasMany
    {
        return $this->hasMany(PropertyAttributeOption::class)->orderBy('sort_order');
    }

    public function propertyTypes(): BelongsToMany
    {
        return $this->belongsToMany(PropertyType::class, 'property_type_attributes');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved')->where('is_active', true);
    }
}
