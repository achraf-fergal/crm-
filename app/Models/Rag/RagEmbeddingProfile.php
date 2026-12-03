<?php

namespace App\Models\Rag;

use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class RagEmbeddingProfile extends RagModel
{
    private const IMMUTABLE_SETTINGS = [
        'profile_key',
        'provider',
        'model',
        'model_version',
        'dimensions',
        'distance_metric',
        'input_format_version',
        'query_format_version',
        'document_format_version',
    ];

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
        'distance_metric',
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

    protected static function booted(): void
    {
        static::updating(function (self $profile): void {
            $status = $profile->getOriginal('status');

            if ($status === 'active' && $profile->status === 'inactive') {
                foreach (self::IMMUTABLE_SETTINGS as $field) {
                    if ($profile->isDirty($field)) {
                        throw new LogicException('Active RAG profile settings cannot be changed.');
                    }
                }

                return;
            }

            if ($status === 'active') {
                foreach (self::IMMUTABLE_SETTINGS as $field) {
                    if ($profile->isDirty($field)) {
                        throw new LogicException('Active RAG profile settings cannot be changed.');
                    }
                }

                if ($profile->isDirty('status') && $profile->status !== 'inactive') {
                    throw new LogicException('An active RAG profile may only be deactivated.');
                }
            }

            if ($status === 'inactive' && $profile->isDirty()) {
                throw new LogicException('Inactive RAG profiles cannot be changed or reactivated.');
            }
        });

        static::deleting(function (self $profile): void {
            if ($profile->status !== 'pending_validation') {
                throw new LogicException('Validated RAG profiles cannot be deleted.');
            }
        });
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
