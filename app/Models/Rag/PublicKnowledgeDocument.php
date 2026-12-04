<?php

namespace App\Models\Rag;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PublicKnowledgeDocument extends RagModel
{
    protected $table = 'public_knowledge_documents';

    protected $primaryKey = 'document_key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'document_key',
        'document_type',
        'source_type',
        'source_id',
        'source_reference',
        'title',
        'content',
        'metadata',
        'document_version',
        'content_hash',
        'embedding_input_hash',
        'current_profile_key',
        'is_eligible',
        'index_status',
        'last_synced_at',
        'last_sync_run_id',
    ];

    protected function casts(): array
    {
        return [
            'source_id' => 'integer',
            'document_version' => 'integer',
            'metadata' => 'array',
            'is_eligible' => 'boolean',
            'last_synced_at' => 'immutable_datetime',
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(RagEmbeddingProfile::class, 'current_profile_key', 'profile_key');
    }

    public function embeddings(): HasMany
    {
        return $this->hasMany(PublicKnowledgeEmbedding::class, 'document_key', 'document_key');
    }
}
