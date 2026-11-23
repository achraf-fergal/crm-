<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaquetteStatusSync extends Model
{
    protected $fillable = [
        'property_id', 'api_connection_id', 'user_id', 'crm_reference', 'maquette_reference',
        'old_status_id', 'old_status_code', 'old_status_name',
        'new_status_id', 'new_status_code', 'new_status_name', 'etat', 'status',
        'attempts', 'http_status', 'http_outcome', 'failure_code', 'failure_message',
        'ip_address', 'last_attempt_at',
    ];

    protected function casts(): array
    {
        return ['last_attempt_at' => 'datetime'];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function apiConnection(): BelongsTo
    {
        return $this->belongsTo(ProjectApiConnection::class, 'api_connection_id');
    }
}
