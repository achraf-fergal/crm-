<?php

namespace App\Models\Rag;

use Illuminate\Database\Eloquent\Relations\HasMany;

class RagEmbeddingProfile extends RagModel
{
    protected $table = 'rag_embedding_profiles';

    protected $primaryKey = 'profile_key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'profile_key',
        'provider',
        'model',
        'model_version',
        'dimensions',
        'input_format_version',
        'query_format_version',
        'document_format_version',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'dimensions' => 'integer',
        ];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PublicKnowledgeDocument::class, 'current_profile_key', 'profile_key');
    }

    public function embeddings(): HasMany
    {
        return $this->hasMany(PublicKnowledgeEmbedding::class, 'profile_key', 'profile_key');
    }
}
