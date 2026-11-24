<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        'external_project_reference',
        'sample_apartment_reference',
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

    public function creator(): BelongsTo
    {
        return $this->createdBy();
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function isPublished(): bool
    {
        return $this->publication_status === self::PUBLICATION_PUBLISHED;
    }

    public function isArchived(): bool
    {
        return $this->publication_status === self::PUBLICATION_ARCHIVED || $this->archived_at !== null;
    }

    public function isPaused(): bool
    {
        return $this->publication_status === self::PUBLICATION_PAUSED;
    }

    public function isDraft(): bool
    {
        return $this->publication_status === self::PUBLICATION_DRAFT;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('publication_status', self::PUBLICATION_PUBLISHED)
            ->whereNull('archived_at');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('publication_status', self::PUBLICATION_PUBLISHED);
    }

    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->where('publication_status', '!=', self::PUBLICATION_ARCHIVED)
            ->whereNull('archived_at');
    }

    public function getMaskedBaseUrlAttribute(): string
    {
        if (blank($this->base_url)) {
            return '';
        }

        $parsed = parse_url($this->base_url);
        if (! $parsed || ! isset($parsed['host'])) {
            return $this->base_url;
        }

        $scheme = $parsed['scheme'] ?? 'https';
        $host = $parsed['host'];
        $port = isset($parsed['port']) ? ':' . $parsed['port'] : '';
        $path = $parsed['path'] ?? '';

        return "{$scheme}://{$host}{$port}{$path}";
    }
}
