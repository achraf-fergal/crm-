<?php

namespace App\Services\Chatbot\Rag;

use App\Models\Rag\PublicKnowledgeDocument;
use App\Models\Rag\RagEmbeddingProfile;
use App\Services\Chatbot\PublicKnowledgeDocumentBuilder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RagDocumentService
{
    public function __construct(
        private readonly PublicKnowledgeDocumentBuilder $builder,
        private readonly GeminiEmbedding2InputFormatter $formatter,
    ) {}

    /**
     * Rebuild one candidate from its authoritative SQLite source and persist it in RAG storage.
     * This intentionally does not run a full synchronization or generate an embedding.
     */
    public function upsertCurrentCandidate(
        string $documentKey,
        string $profileKey,
        bool $retryFailed = false,
        ?string $syncRunId = null,
    ): ?PublicKnowledgeDocument {
        $connection = DB::connection(config('chatbot-rag.connection', 'pgsql_rag'));

        return $connection->transaction(function () use ($documentKey, $profileKey, $retryFailed, $syncRunId): ?PublicKnowledgeDocument {
            $profile = RagEmbeddingProfile::query()
                ->whereKey($profileKey)
                ->lockForUpdate()
                ->first();
            if (! $profile || $profile->status !== 'active') {
                throw new RuntimeException('The requested active RAG embedding profile does not exist.');
            }

            $document = PublicKnowledgeDocument::query()
                ->whereKey($documentKey)
                ->lockForUpdate()
                ->first();

            // Build the source only after obtaining the RAG row lock.
            $candidate = $this->builder->buildForCandidate($documentKey);
            if ($candidate === null) {
                $this->deactivateLockedDocument($document);

                return null;
            }

            $existingEmbedding = $document?->embeddings()
                ->where('profile_key', $profile->profile_key)
                ->lockForUpdate()
                ->first();

            // Revalidate SQLite after all RAG row locks are held and just
            // before computing the hash and writing this candidate snapshot.
            $candidate = $this->builder->buildForCandidate($documentKey);
            if ($candidate === null) {
                $this->deactivateLockedDocument($document);

                return null;
            }

            $formattedInput = $this->formatter->formatDocument(
                $candidate['title'],
                $candidate['content'],
                $profile->document_format_version,
            );
            $inputHash = hash('sha256', $formattedInput);
            $sameInput = $document
                && $document->current_profile_key === $profile->profile_key
                && hash_equals((string) $document->embedding_input_hash, $inputHash);
            $sameEmbeddingInput = $existingEmbedding
                && hash_equals((string) $existingEmbedding->embedding_input_hash, $inputHash);
            $preserveIndexed = $sameInput && $sameEmbeddingInput && $existingEmbedding?->status === 'indexed';
            $preserveExistingFailure = ! $retryFailed && $sameInput && $sameEmbeddingInput && $existingEmbedding?->status === 'failed';

            $document?->embeddings()->where('profile_key', '!=', $profile->profile_key)->update([
                'embedding' => null,
                'status' => 'inactive',
                'error_code' => null,
                'generated_at' => null,
                'updated_at' => now(),
            ]);

            $document ??= new PublicKnowledgeDocument(['document_key' => $documentKey]);
            $document->forceFill([
                'document_type' => $candidate['document_type'],
                'source_type' => $candidate['source_type'],
                'source_id' => $candidate['source_id'],
                'source_reference' => $candidate['source_reference'],
                'title' => $candidate['title'],
                'content' => $candidate['content'],
                'metadata' => $candidate['metadata'],
                'document_version' => $candidate['document_version'],
                'content_hash' => $candidate['content_hash'],
                'embedding_input_hash' => $inputHash,
                'current_profile_key' => $profile->profile_key,
                'is_eligible' => true,
                'index_status' => $preserveIndexed ? 'indexed' : ($preserveExistingFailure ? 'failed' : 'pending'),
                'last_synced_at' => now(),
                'last_sync_run_id' => $syncRunId ?? $document->last_sync_run_id,
            ])->save();

            $embedding = $existingEmbedding ?? $document->embeddings()->make([
                'profile_key' => $profile->profile_key,
            ]);

            if (! $preserveIndexed && ! $preserveExistingFailure) {
                $embedding->forceFill([
                    'profile_key' => $profile->profile_key,
                    'dimensions' => $profile->dimensions,
                    'embedding' => null,
                    'embedding_input_hash' => $inputHash,
                    'status' => 'pending',
                    'error_code' => null,
                    'generated_at' => null,
                ])->save();
            }

            $verifiedCandidate = $this->builder->buildForCandidate($documentKey);
            if (! $verifiedCandidate) {
                throw new RuntimeException('The SQLite source changed during RAG synchronization; retry this candidate.');
            }
            $verifiedInputHash = hash('sha256', $this->formatter->formatDocument(
                $verifiedCandidate['title'],
                $verifiedCandidate['content'],
                $profile->document_format_version,
            ));
            if (
                ! hash_equals((string) $candidate['content_hash'], (string) $verifiedCandidate['content_hash'])
                || ! hash_equals($inputHash, $verifiedInputHash)
            ) {
                throw new RuntimeException('The SQLite source changed during RAG synchronization; retry this candidate.');
            }

            return $document->refresh();
        });
    }

    public function markInactive(string $documentKey): bool
    {
        return DB::connection(config('chatbot-rag.connection', 'pgsql_rag'))->transaction(function () use ($documentKey): bool {
            $document = PublicKnowledgeDocument::query()->whereKey($documentKey)->lockForUpdate()->first();

            return $this->deactivateLockedDocument($document);
        });
    }

    private function deactivateLockedDocument(?PublicKnowledgeDocument $document): bool
    {
        if (! $document) {
            return false;
        }

        $document->forceFill([
            'is_eligible' => false,
            'index_status' => 'inactive',
            'last_synced_at' => now(),
        ])->save();
        $document->embeddings()->update([
            'embedding' => null,
            'status' => 'inactive',
            'error_code' => null,
            'generated_at' => null,
            'updated_at' => now(),
        ]);

        return true;
    }
}
