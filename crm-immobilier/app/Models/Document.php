<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    protected $fillable = [
        'reference',
        'documentable_type',
        'documentable_id',
        'document_category_id',
        'title',
        'original_name',
        'path',
        'mime_type',
        'size',
        'notes',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    /**
     * Boot the model.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Document $document) {
            if (empty($document->reference)) {
                $document->reference = self::generateReference();
            }
        });

        static::deleted(function (Document $document) {
            if ($document->path && Storage::disk('local')->exists($document->path)) {
                Storage::disk('local')->delete($document->path);
            }
        });
    }

    /**
     * Génère une référence unique de document.
     * Format : DOC-YYYYMMDD-XXX
     */
    public static function generateReference(): string
    {
        $prefix = 'DOC-'.date('Ymd');

        $lastDocument = self::where('reference', 'like', $prefix.'-%')
            ->orderBy('reference', 'desc')
            ->first();

        if ($lastDocument) {
            $lastNumber = intval(substr($lastDocument->reference, -3));
            $newNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '001';
        }

        return $prefix.'-'.$newNumber;
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class, 'document_category_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Taille lisible (ex: 2.5 Mo).
     */
    public function humanReadableSize(): string
    {
        $bytes = $this->size;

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
