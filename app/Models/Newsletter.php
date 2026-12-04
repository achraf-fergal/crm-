<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Newsletter extends Model
{
    /** @use HasFactory<NewsletterFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'subject',
        'content',
        'status',
        'scheduled_at',
        'sent_at',
        'filters',
        'created_by',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
        'filters' => 'array',
    ];

    public static array $statuses = [
        'draft' => 'Brouillon',
        'scheduled' => 'Programmée',
        'sending' => 'Envoi en cours',
        'sent' => 'Envoyée',
        'cancelled' => 'Annulée',
    ];

    public function getStatusLabelAttribute(): string
    {
        return self::$statuses[$this->status] ?? $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'sent' => 'success',
            'scheduled' => 'info',
            'sending' => 'warning',
            'cancelled' => 'danger',
            default => 'secondary',
        };
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isScheduled(): bool
    {
        return $this->status === 'scheduled';
    }

    public function isSent(): bool
    {
        return $this->status === 'sent';
    }

    public function canBeEdited(): bool
    {
        return in_array($this->status, ['draft', 'scheduled'], true);
    }

    public function canBeDeleted(): bool
    {
        return in_array($this->status, ['draft', 'scheduled', 'cancelled'], true);
    }

    public function canBeSent(): bool
    {
        return in_array($this->status, ['draft', 'scheduled'], true);
    }

    public function canBeCancelled(): bool
    {
        return $this->status === 'scheduled';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(NewsletterLog::class);
    }

    public function sentLogs(): HasMany
    {
        return $this->logs()->where('status', 'sent');
    }

    public function failedLogs(): HasMany
    {
        return $this->logs()->where('status', 'failed');
    }

    public function pendingLogs(): HasMany
    {
        return $this->logs()->where('status', 'pending');
    }
}
