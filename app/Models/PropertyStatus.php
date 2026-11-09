<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PropertyStatus extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'color',
        'icon',
        'sort_order',
        'is_default',
        'active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_default' => 'boolean',
        'active' => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();

        // Il ne peut exister qu'un seul statut par défaut.
        static::saving(function (PropertyStatus $status) {
            if ($status->is_default) {
                static::where('id', '!=', $status->id)->update(['is_default' => false]);
            }
        });
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }
}
