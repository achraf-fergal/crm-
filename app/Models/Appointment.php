<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    protected $fillable = [
        'reference',
        'client_id',
        'property_id',
        'user_id',
        'appointment_date',
        'start_time',
        'end_time',
        'status',
        'notes',
    ];

    protected $casts = [
        'appointment_date' => 'date',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($appointment) {
            if (empty($appointment->reference)) {
                $appointment->reference = self::generateReference();
            }
        });
    }

    /**
     * Generate a unique reference for the appointment.
     * Format: RDV-YYYYMMDD-XXX (ex: RDV-20260720-001)
     */
    public static function generateReference(): string
    {
        $prefix = 'RDV-'.date('Ymd');

        // Trouver le dernier rendez-vous avec ce préfixe
        $lastAppointment = self::where('reference', 'like', $prefix.'-%')
            ->orderBy('reference', 'desc')
            ->first();

        if ($lastAppointment) {
            // Extraire le numéro séquentiel (3 derniers caractères)
            $lastNumber = intval(substr($lastAppointment->reference, -3));
            $newNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '001';
        }

        return $prefix.'-'.$newNumber;
    }

    /**
     * Client
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Bien immobilier
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * Agent commercial
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function report(): HasOne
    {
        return $this->hasOne(VisitReport::class);
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function internalNotes(): MorphMany
    {
        return $this->morphMany(Note::class, 'noteable')->latest();
    }

    /**
     * Filtre les rendez-vous visibles sur le calendrier pour une période donnée.
     */
    public function scopeVisibleInCalendar(Builder $query, Carbon $start, Carbon $end): Builder
    {
        return $query
            ->whereNotNull('appointment_date')
            ->whereNotNull('start_time')
            ->whereHas('client')
            ->whereHas('property')
            ->whereBetween('appointment_date', [$start->toDateString(), $end->toDateString()]);
    }
}
