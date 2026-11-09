<?php

namespace App\Models;

use Database\Factories\InquiryActivityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InquiryActivity extends Model
{
    /** @use HasFactory<InquiryActivityFactory> */
    use HasFactory;

    protected $fillable = [
        'inquiry_id',
        'user_id',
        'action',
        'notes',
    ];

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
