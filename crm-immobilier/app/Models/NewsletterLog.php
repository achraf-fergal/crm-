<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsletterLog extends Model
{
    /** @use HasFactory<NewsletterLogFactory> */
    use HasFactory;

    protected $fillable = [
        'newsletter_id',
        'recipient_email',
        'recipient_name',
        'recipient_type',
        'recipient_id',
        'status',
        'sent_at',
        'error_message',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function newsletter(): BelongsTo
    {
        return $this->belongsTo(Newsletter::class);
    }

    public function recipient()
    {
        return $this->morphTo();
    }
}
