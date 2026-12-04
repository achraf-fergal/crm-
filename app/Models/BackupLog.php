<?php

namespace App\Models;

use Database\Factories\BackupLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackupLog extends Model
{
    /** @use HasFactory<BackupLogFactory> */
    use HasFactory;

    protected $fillable = [
        'type',
        'status',
        'filename',
        'path',
        'size',
        'duration',
        'message',
        'created_by',
    ];

    protected $casts = [
        'size' => 'integer',
        'duration' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function humanReadableSize(): string
    {
        $bytes = $this->size;

        if ($bytes === null || $bytes < 0) {
            return '-';
        }

        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2).' Go';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' Mo';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2).' Ko';
        }

        return $bytes.' octets';
    }
}
