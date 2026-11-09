<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientField extends Model
{
    /** @use HasFactory<ClientFieldFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'options',
        'required',
        'status',
        'sort_order',
    ];

    protected $casts = [
        'options' => 'array',
        'required' => 'boolean',
        'status' => 'boolean',
    ];

    /**
     * Valeurs enregistrées pour ce champ (sur différents clients).
     */
    public function values(): HasMany
    {
        return $this->hasMany(ClientFieldValue::class);
    }
}
