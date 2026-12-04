<?php

namespace App\Services\Chatbot\Rag;

use App\Models\Rag\PublicKnowledgeDocument;
use App\Models\Rag\PublicKnowledgeEmbedding;
use App\Models\Rag\RagEmbeddingProfile;
use App\Services\Chatbot\PublicKnowledgeDocumentBuilder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class RagEmbeddingService
{
    public function __construct(
        private readonly PublicKnowledgeDocumentBuilder $builder,
        private readonly GeminiEmbedding2InputFormatter $formatter,
    ) {}

    /**
     * Persist a provider-generated vector after locking and revalidating its profile and source document.
     *
     * @param  array<int, int|float>  $vector
     */
    public function storeGeneratedEmbedding(
        string $documentKey,
        string $profileKey,
        string $inputHash,
        array $vector,
    ): PublicKnowledgeEmbedding {
        $connection = DB::connection(config('chatbot-rag.connection', 'pgsql_rag'));

        return $connection->transaction(function () use ($documentKey, $profileKey, $inputHash, $vector): PublicKnowledgeEmbedding {
            $profile = RagEmbeddingProfile::query()
                ->whereKey($profileKey)
                ->lockForUpdate()
                ->first();
            $document = PublicKnowledgeDocument::query()
                ->whereKey($documentKey)
                ->lockForUpdate()
                ->first();

            $this->assertCurrentIndexingState($profile, $document, $profileKey, $inputHash);

            if (count($vector) !== $profile->dimensions) {
                throw new InvalidArgumentException('The embedding vector dimension does not match its profile.');
            }

            $normalized = [];
            foreach ($vector as $value) {
                if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value)) {
                    throw new InvalidArgumentException('Embedding values must be finite numbers.');
                }
                $normalized[] = sprintf('%.17g', (float) $value);
            }

            $embedding = PublicKnowledgeEmbedding::query()
                ->where('document_key', $documentKey)
                ->where('profile_key', $profileKey)
                ->lockForUpdate()
                ->first();

            if ($embedding?->status === 'indexed'
                && hash_equals((string) $embedding->embedding_input_hash, $inputHash)) {
                return $embedding;
            }

            $embedding ??= new PublicKnowledgeEmbedding([
                'document_key' => $documentKey,
                'profile_key' => $profileKey,
            ]);
            $embedding->forceFill([
                'document_key' => $documentKey,
                'profile_key' => $profileKey,
                'dimensions' => $profile->dimensions,
                'embedding' => '['.implode(',', $normalized).']',
                'embedding_input_hash' => $inputHash,
                'status' => 'indexed',
                'error_code' => null,
                'generated_at' => now(),
            ])->save();

            $document->forceFill(['index_status' => 'indexed'])->save();

            $storedEmbedding = $embedding->refresh();
            $storedVector = $storedEmbedding->embedding;
            if (! is_string($storedVector) || ! preg_match('/\A\[.*\]\z/s', $storedVector)) {
                throw new RuntimeException('The stored RAG vector could not be read back.');
            }
            $storedValues = trim(substr($storedVector, 1, -1)) === ''
                ? []
                : explode(',', trim(substr($storedVector, 1, -1)));
            if (count($storedValues) !== $profile->dimensions) {
                throw new RuntimeException('The stored RAG vector has an unexpected dimension.');
            }
            foreach ($storedValues as $value) {
                if (! is_numeric($value) || ! is_finite((float) $value)) {
                    throw new RuntimeException('The stored RAG vector contains an invalid value.');
                }
            }

            return $storedEmbedding;
        });
    }

    public function markFailed(
        string $documentKey,
        string $profileKey,
        string $expectedInputHash,
        string $errorCode,
    ): void {
        if (! preg_match('/\A[a-z][a-z0-9_]{1,63}\z/', $errorCode)) {
            throw new InvalidArgumentException('RAG error code must be a short lowercase identifier.');
        }

        $connection = DB::connection(config('chatbot-rag.connection', 'pgsql_rag'));
        $connection->transaction(function () use ($documentKey, $profileKey, $expectedInputHash, $errorCode): void {
            $profile = RagEmbeddingProfile::query()
                ->whereKey($profileKey)
                ->lockForUpdate()
                ->first();
            $document = PublicKnowledgeDocument::query()
                ->whereKey($documentKey)
                ->lockForUpdate()
                ->first();

            $this->assertCurrentIndexingState($profile, $document, $profileKey, $expectedInputHash);

            $embedding = PublicKnowledgeEmbedding::query()
                ->where('document_key', $documentKey)
                ->where('profile_key', $profileKey)
                ->lockForUpdate()
                ->first() ?? new PublicKnowledgeEmbedding([
                    'document_key' => $documentKey,
                    'profile_key' => $profileKey,
                ]);
            $embedding->forceFill([
                'dimensions' => $profile->dimensions,
                'embedding' => null,
                'embedding_input_hash' => $expectedInputHash,
                'status' => 'failed',
                'error_code' => $errorCode,
                'generated_at' => null,
            ])->save();
            $document->forceFill(['index_status' => 'failed'])->save();
        });
    }

    private function assertCurrentIndexingState(
        ?RagEmbeddingProfile $profile,
        ?PublicKnowledgeDocument $document,
        string $profileKey,
        string $expectedInputHash,
    ): void {
        if (! $profile || $profile->status !== 'active') {
            throw new RuntimeException('The RAG embedding profile is missing or inactive.');
        }
        if (! $document || ! $document->is_eligible || $document->index_status === 'inactive') {
            throw new RuntimeException('The RAG document is no longer eligible for indexing.');
        }
        if ($document->current_profile_key !== $profileKey) {
            throw new InvalidArgumentException('The embedding profile does not match the document profile.');
        }
        if (! hash_equals((string) $document->embedding_input_hash, $expectedInputHash)) {
            throw new InvalidArgumentException('The document input changed while the embedding was being generated.');
        }

        $sourceDocument = $this->builder->buildForCandidate($document->document_key);
        if (! $sourceDocument) {
            throw new RuntimeException('The SQLite source is no longer eligible for indexing.');
        }
        $currentInput = $this->formatter->formatDocument(
            $sourceDocument['title'],
            $sourceDocument['content'],
            $profile->document_format_version,
        );
        if (! hash_equals($expectedInputHash, hash('sha256', $currentInput))
            || ! hash_equals((string) $document->content_hash, $sourceDocument['content_hash'])) {
            throw new InvalidArgumentException('The SQLite source changed while the embedding was being generated.');
        }

        if (! in_array($profile->distance_metric, ['cosine', 'l2', 'inner_product'], true)) {
            throw new RuntimeException('The RAG profile has an unsupported distance metric.');
        }
    }
}
