<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Campaign extends Model
{
    /** @use HasFactory<CampaignFactory> */
    use HasFactory;

    protected $fillable = [
        'reference',
        'name',
        'description',
        'type',
        'channel',
        'budget',
        'start_date',
        'end_date',
        'status',
        'target_audience',
        'landing_url',
        'created_by',
    ];

    protected $casts = [
        'budget' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public static array $types = [
        'advertising' => 'Publicité',
        'promotion' => 'Promotion',
        'event' => 'Événement',
        'email' => 'Email',
        'social_media' => 'Réseaux sociaux',
        'portal' => 'Portail web',
        'other' => 'Autre',
    ];

    public static array $channels = [
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'google' => 'Google',
        'whatsapp' => 'WhatsApp',
        'email' => 'Email',
        'website' => 'Site web',
        'phone' => 'Téléphone',
        'agency' => 'Agence',
        'other' => 'Autre',
    ];

    public static array $statuses = [
        'draft' => 'Brouillon',
        'planned' => 'Planifiée',
        'active' => 'Active',
        'completed' => 'Terminée',
        'cancelled' => 'Annulée',
    ];

    protected static function booted(): void
    {
        static::creating(function ($campaign) {
            if (empty($campaign->reference)) {
                $campaign->reference = 'CMP-'.now()->format('Y').'-'.strtoupper(Str::random(6));
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::$types[$this->type] ?? $this->type;
    }

    public function getChannelLabelAttribute(): string
    {
        return self::$channels[$this->channel] ?? $this->channel;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::$statuses[$this->status] ?? $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'active' => 'success',
            'planned' => 'info',
            'completed' => 'primary',
            'cancelled' => 'danger',
            default => 'secondary',
        };
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
