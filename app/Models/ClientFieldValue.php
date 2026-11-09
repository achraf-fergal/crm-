<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientFieldValue extends Model
{
    protected $fillable = [
        'client_id',
        'client_field_id',
        'value',
    ];

    /**
     * Le client auquel appartient cette valeur.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Le champ personnalisé correspondant à cette valeur.
     */
    public function clientField(): BelongsTo
    {
        return $this->belongsTo(ClientField::class);
    }
}
