<?php

namespace App\Models\Rag;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicKnowledgeEmbedding extends RagModel
{
    protected $table = 'public_knowledge_embeddings';

    protected $fillable = [
        'document_key',
        'profile_key',
        'dimensions',
        'embedding',
        'embedding_input_hash',
        'status',
        'error_code',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'dimensions' => 'integer',
            'generated_at' => 'immutable_datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(PublicKnowledgeDocument::class, 'document_key', 'document_key');
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(RagEmbeddingProfile::class, 'profile_key', 'profile_key');
    }
}
