<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\Notifiable;

class Client extends Model
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'reference',
        'first_name',
        'last_name',
        'phone',
        'email',
        'budget',
        'property_type_id',
        'client_source_id',
        'campaign_id',
        'city',
        'address',
        'status',
        'is_active',
        'source',
        'last_contact_at',
        'assigned_to',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'budget' => 'decimal:2',
        'last_contact_at' => 'date',
        'is_active' => 'boolean',
    ];

    public function propertyType(): BelongsTo
    {
        return $this->belongsTo(PropertyType::class);
    }

    public function clientSource(): BelongsTo
    {
        return $this->belongsTo(ClientSource::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function getFullNameAttribute(): string
    {
        return $this->first_name.' '.$this->last_name;
    }

    public function fieldValues(): HasMany
    {
        return $this->hasMany(ClientFieldValue::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function internalNotes(): MorphMany
    {
        return $this->morphMany(Note::class, 'noteable')->latest();
    }
    public function user(): BelongsTo
{
    return $this->belongsTo(User::class, 'user_id', 'id');
}
}
