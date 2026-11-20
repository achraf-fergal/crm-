<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ProjectApiConnection extends Model
{
    public const PROVIDER_MAQUETTE = 'maquette';

    public const ENDPOINT_MODE_V1 = 'v1';

    public const PUBLICATION_DRAFT = 'draft';

    public const PUBLICATION_PUBLISHED = 'published';

    public const PUBLICATION_PAUSED = 'paused';

    public const PUBLICATION_ARCHIVED = 'archived';

    protected $fillable = [
        'project_id',
        'name',
        'provider',
        'base_url',
        'status_url',
        'endpoint_mode',
        'credentials',
        'publication_status',
        'health_status',
        'last_tested_at',
        'last_success_at',
        'last_error_code',
        'last_error_message',
        'created_by',
        'published_by',
        'published_at',
        'archived_at',
    ];

    protected $hidden = [
        'credentials',
    ];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'last_tested_at' => 'datetime',
            'last_success_at' => 'datetime',
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ProjectApiConnection $connection): void {
            if (blank($connection->public_id)) {
                $connection->public_id = (string) Str::uuid();
            }

            if (blank($connection->provider)) {
                $connection->provider = self::PROVIDER_MAQUETTE;
            }

            if (blank($connection->endpoint_mode)) {
                $connection->endpoint_mode = self::ENDPOINT_MODE_V1;
            }
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'maquette_api_connection_id');
    }

    public function statusSyncs(): HasMany
    {
        return $this->hasMany(MaquetteStatusSync::class, 'api_connection_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
