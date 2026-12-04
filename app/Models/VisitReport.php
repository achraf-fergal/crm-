<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitReport extends Model
{
    /** @use HasFactory<VisitReportFactory> */
    use HasFactory;

    protected $fillable = [

        'appointment_id',
        'client_present',
        'interest_level',
        'comments',
        'next_action',
        'follow_up_date',

    ];

    protected function casts(): array
    {
        return [

            'client_present' => 'boolean',
            'follow_up_date' => 'date',

        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
