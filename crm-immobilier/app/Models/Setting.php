<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'label',
        'description',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    /**
     * Récupère une valeur de paramètre avec une valeur par défaut.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();

        if (! $setting || $setting->value === null) {
            return $default;
        }

        return match ($setting->type) {
            'boolean' => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
            'number' => is_numeric($setting->value) ? (float) $setting->value : $setting->value,
            'json' => json_decode($setting->value, true),
            default => $setting->value,
        };
    }

    /**
     * Met à jour ou crée un paramètre.
     */
    public static function setValue(string $key, mixed $value, array $attributes = []): self
    {
        $setting = static::firstOrNew(['key' => $key]);

        $setting->value = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;

        foreach ($attributes as $attribute => $attributeValue) {
            $setting->{$attribute} = $attributeValue;
        }

        $setting->save();

        return $setting;
    }
}
