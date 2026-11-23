<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Inquiry extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'assigned_to',
        'inquiry_type',
        'project_id',
        'property_id',
        'subject',
        'message',
        'preferred_date',
        'preferred_time',
        'proposed_date',
        'proposed_time',
        'proposed_message',
        'cancellation_reason',
        'status',
        'notes',
        'processed_at',
        'reference',
        'details',
    ];

protected $casts = [
    'processed_at' => 'datetime',
    'preferred_date' => 'date',
    'proposed_date' => 'date',
    'details' => 'array',
];

    protected static function booted(): void
    {
        static::created(function (Inquiry $inquiry) {
            if (empty($inquiry->reference)) {
                $inquiry->update(['reference' => 'INQ-'.str_pad($inquiry->id, 6, '0', STR_PAD_LEFT)]);
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(InquiryActivity::class)->latest();
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function internalNotes(): MorphMany
    {
        return $this->morphMany(Note::class, 'noteable')->latest();
    }

    public function isVisit(): bool
    {
        return $this->inquiry_type === 'visit';
    }

    public function isContact(): bool
    {
        return $this->inquiry_type === 'contact';
    }

    public function isInfoProperty(): bool
    {
        return $this->inquiry_type === 'info_property';
    }

    public function isInfoProject(): bool
    {
        return $this->inquiry_type === 'info_project';
    }

    public function isPurchase(): bool
    {
        return $this->inquiry_type === 'purchase';
    }

    public function isReservation(): bool
    {
        return $this->inquiry_type === 'reservation';
    }

    public function isAcquisition(): bool
    {
        return $this->isPurchase() || $this->isReservation();
    }

    public function isCommunication(): bool
    {
        return $this->isContact() || $this->isInfoProperty() || $this->isInfoProject() || $this->isAcquisition();
    }

    public function isNew(): bool
    {
        return $this->status === 'new';
    }

    public function isAssigned(): bool
    {
        return $this->status === 'assigned';
    }

    public function isProcessed(): bool
    {
        return $this->status === 'processed';
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    public function isConverted(): bool
    {
        return $this->status === 'converted';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isRescheduleRequested(): bool
    {
        return $this->status === 'reschedule_requested';
    }

    public function canBeAssigned(): bool
    {
        return $this->isNew();
    }

    public function canBeProcessed(): bool
    {
        return $this->isVisit() && ($this->isAssigned() || $this->isRescheduleRequested());
    }

    public function canBeMarkedProcessed(): bool
    {
        return $this->isCommunication() && ($this->isAssigned() || $this->isRescheduleRequested());
    }

    public function canBeClosed(): bool
    {
        return $this->isCommunication() && ($this->isAssigned() || $this->isProcessed() || $this->isRescheduleRequested());
    }

    public function canBeCancelled(): bool
    {
        return $this->isVisit() && ($this->isAssigned() || $this->isRescheduleRequested() || $this->isConverted());
    }

    public function canBeCommunicated(): bool
    {
        return $this->isCommunication() && ($this->isAssigned() || $this->isProcessed() || $this->isRescheduleRequested());
    }

    public function recordActivity(string $action, ?string $notes = null, ?int $userId = null): InquiryActivity
    {
        return $this->activities()->create([
            'user_id' => $userId,
            'action' => $action,
            'notes' => $notes,
        ]);
    }
}
