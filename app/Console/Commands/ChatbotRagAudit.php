<?php

namespace App\Console\Commands;

use App\Models\Rag\RagEmbeddingProfile;
use App\Services\Chatbot\PublicKnowledgeDocumentBuilder;
use App\Services\Chatbot\Rag\GeminiEmbedding2InputFormatter;
use App\Services\Chatbot\Rag\RagEmbeddingProfileService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ChatbotRagAudit extends Command
{
    protected $signature = 'chatbot:rag:audit';

    protected $description = 'Read-only audit of current SQLite RAG sources and Supabase index coverage.';

    public function handle(
        PublicKnowledgeDocumentBuilder $builder,
        GeminiEmbedding2InputFormatter $formatter,
        RagEmbeddingProfileService $profileValidator,
    ): int {
        $sourceCounts = ['project' => 0, 'phase' => 0, 'property' => 0];
        $sources = [];
        $profile = null;

        try {
            $connection = DB::connection(config('chatbot-rag.connection', 'pgsql_rag'));
            if ($connection->getDriverName() !== 'pgsql') {
                $this->error('RAG audit requires the administrative PostgreSQL connection.');

                return self::FAILURE;
            }

            $profile = RagEmbeddingProfile::query()
                ->where('status', 'active')
                ->orderByDesc('updated_at')
                ->first();

            foreach ($builder->iterateEligibleDocuments(100) as $candidate) {
                $sourceCounts[$candidate['document_type']]++;
                $sources[$candidate['document_key']] = [
                    'document_type' => $candidate['document_type'],
                    'content_hash' => $candidate['content_hash'],
                    'input_hash' => $profile
                        ? hash('sha256', $formatter->formatDocument(
                            $candidate['title'],
                            $candidate['content'],
                            $profile->document_format_version,
                        ))
                        : null,
                ];
            }

            $schema = config('database.connections.pgsql_rag.schema', 'chatbot');
            if (! is_string($schema) || ! preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $schema)) {
                $this->error('RAG audit schema configuration is invalid.');

                return self::FAILURE;
            }

            $documents = $connection->table($schema.'.public_knowledge_documents')
                ->get([
                    'document_key', 'document_type', 'source_type', 'source_id',
                    'current_profile_key', 'is_eligible', 'index_status',
                    'content_hash', 'embedding_input_hash',
                ])
                ->keyBy('document_key');

            $embeddings = $connection->table($schema.'.public_knowledge_embeddings')
                ->select([
                    'document_key', 'profile_key', 'dimensions',
                    'embedding_input_hash', 'status', 'error_code',
                ])
                ->selectRaw('CASE WHEN embedding IS NULL THEN NULL ELSE vector_dims(embedding) END AS vector_dimensions')
                ->get()
                ->keyBy(fn (object $embedding): string => $embedding->document_key.'|'.$embedding->profile_key);

            $documentStatusCounts = $this->countBy($documents, 'index_status');
            $documentTypeCounts = $this->countBy($documents->where('is_eligible', true), 'document_type');
            $embeddingStatusCounts = $this->countBy($embeddings, 'status');
            $pendingWithoutErrorCode = $embeddings
                ->filter(fn (object $embedding): bool => $embedding->status === 'pending' && blank($embedding->error_code))
                ->count();
            $failedErrorCodes = $embeddings
                ->where('status', 'failed')
                ->countBy(fn (object $embedding): string => (string) ($embedding->error_code ?? 'missing_error_code'));
            $activeProfileEmbeddingCount = $profile
                ? $embeddings->where('profile_key', $profile->profile_key)->count()
                : 0;
            $correctlyDimensionedIndexedVectors = $embeddings
                ->filter(fn (object $embedding): bool => $embedding->status === 'indexed'
                    && (int) $embedding->vector_dimensions === 1536)
                ->count();

            $this->line('SQLite eligible sources: project '.$sourceCounts['project'].', phase '.$sourceCounts['phase'].', property '.$sourceCounts['property'].', total '.count($sources).'.');
            $this->line('Supabase documents: total '.$documents->count().', eligible '.$documents->where('is_eligible', true)->count().', indexed '.($documentStatusCounts['indexed'] ?? 0).', pending '.($documentStatusCounts['pending'] ?? 0).', failed '.($documentStatusCounts['failed'] ?? 0).', inactive '.($documentStatusCounts['inactive'] ?? 0).'.');
            $this->line('Supabase eligible documents by type: project '.($documentTypeCounts['project'] ?? 0).', phase '.($documentTypeCounts['phase'] ?? 0).', property '.($documentTypeCounts['property'] ?? 0).'.');
            $this->line('Supabase embeddings: total '.$embeddings->count().', indexed '.($embeddingStatusCounts['indexed'] ?? 0).', pending '.($embeddingStatusCounts['pending'] ?? 0).', failed '.($embeddingStatusCounts['failed'] ?? 0).', inactive '.($embeddingStatusCounts['inactive'] ?? 0).'.');
            $this->line('Active-profile embeddings: '.$activeProfileEmbeddingCount.'; indexed vectors with 1536 dimensions: '.$correctlyDimensionedIndexedVectors.'.');
            $this->line('Pending embeddings without an error code: '.$pendingWithoutErrorCode.'. Failed error codes: '.($failedErrorCodes->isEmpty() ? 'none' : $failedErrorCodes->map(fn (int $count, string $code): string => $code.'='.$count)->implode(', ')).'.');

            if (! $profile) {
                $this->error('No active RAG embedding profile is available for hash and vector audit.');

                return self::FAILURE;
            }

            $profileExpected = config('chatbot-rag.gemini_embedding_2', []);
            try {
                $profileValidator->validateConfiguration($profile->only(array_keys($profileExpected)));
                $profileValidator->validateConfiguration($profileExpected);
                $profileMatches = collect($profileExpected)->every(
                    fn (mixed $value, string $key): bool => (string) $profile->getAttribute($key) === (string) $value,
                );
            } catch (Throwable) {
                $profileMatches = false;
            }
            $this->line('Active embedding profile '.$profile->profile_key.': '.($profileMatches ? 'matches configured Gemini Embedding 2 profile' : 'MISMATCH').'.');

            $missingDocuments = 0;
            $staleDocuments = 0;
            $documentHashMismatches = 0;
            $invalidCurrentVectors = 0;
            $validVectors = 0;
            $indexedVectorsForIneligibleDocuments = 0;
            $oldIndexedEmbeddings = 0;

            foreach ($sources as $documentKey => $source) {
                $document = $documents->get($documentKey);
                if (! $document || ! (bool) $document->is_eligible) {
                    $missingDocuments++;

                    continue;
                }

                if (
                    $document->document_type !== $source['document_type']
                    || $document->source_type !== $source['document_type']
                    || (int) $document->source_id !== (int) substr($documentKey, strpos($documentKey, ':') + 1)
                    || ! hash_equals((string) $document->content_hash, $source['content_hash'])
                    || ! hash_equals((string) $document->embedding_input_hash, (string) $source['input_hash'])
                    || $document->current_profile_key !== $profile->profile_key
                ) {
                    $documentHashMismatches++;
                }

                $embedding = $embeddings->get($documentKey.'|'.$profile->profile_key);
                if (
                    $document->index_status === 'indexed'
                    && $embedding
                    && $embedding->status === 'indexed'
                    && $embedding->embedding_input_hash === $source['input_hash']
                    && (int) $embedding->dimensions === (int) $profile->dimensions
                    && (int) $embedding->vector_dimensions === (int) $profile->dimensions
                    && $document->current_profile_key === $profile->profile_key
                    && hash_equals((string) $document->embedding_input_hash, (string) $source['input_hash'])
                ) {
                    $validVectors++;
                } else {
                    $invalidCurrentVectors++;
                }
            }

            foreach ($documents as $document) {
                if ((bool) $document->is_eligible && ! isset($sources[$document->document_key])) {
                    $staleDocuments++;
                }
                if (! (bool) $document->is_eligible && $document->index_status === 'indexed') {
                    $indexedVectorsForIneligibleDocuments++;
                }
            }

            foreach ($embeddings as $embedding) {
                if ($embedding->status !== 'indexed') {
                    continue;
                }
                $document = $documents->get($embedding->document_key);
                if (
                    ! $document
                    || ! (bool) $document->is_eligible
                    || $embedding->profile_key !== $profile->profile_key
                    || $embedding->embedding_input_hash !== $document->embedding_input_hash
                    || (int) $embedding->dimensions !== (int) $profile->dimensions
                    || (int) $embedding->vector_dimensions !== (int) $profile->dimensions
                ) {
                    $oldIndexedEmbeddings++;
                }
            }

            $coverage = count($sources) > 0
                ? number_format($validVectors / count($sources) * 100, 2).'% ('.$validVectors.'/'.count($sources).')'
                : 'not applicable (no eligible SQLite sources)';

            $this->line('Missing eligible documents: '.$missingDocuments.'.');
            $this->line('Eligible Supabase documents absent from current SQLite sources: '.$staleDocuments.'.');
            $this->line('Document type/profile/hash mismatches: '.$documentHashMismatches.'.');
            $this->line('Eligible sources without a valid current-profile vector: '.$invalidCurrentVectors.'.');
            $this->line('Indexed vectors for ineligible documents: '.$indexedVectorsForIneligibleDocuments.'.');
            $this->line('Old, orphaned, or dimension-mismatched indexed embeddings: '.$oldIndexedEmbeddings.'.');
            $this->line('Verified indexing coverage: '.$coverage.'.');

            $ready = $profileMatches
                && count($sources) > 0
                && $missingDocuments === 0
                && $staleDocuments === 0
                && $documentHashMismatches === 0
                && $invalidCurrentVectors === 0
                && $indexedVectorsForIneligibleDocuments === 0
                && $oldIndexedEmbeddings === 0
                && ($documentStatusCounts['pending'] ?? 0) === 0
                && ($documentStatusCounts['failed'] ?? 0) === 0
                && ($embeddingStatusCounts['pending'] ?? 0) === 0
                && ($embeddingStatusCounts['failed'] ?? 0) === 0;

            $this->line('Phase 3F live index audit: '.($ready ? 'READY' : 'NOT READY').'.');

            return $ready ? self::SUCCESS : self::FAILURE;
        } catch (Throwable $exception) {
            Log::warning('Read-only RAG index audit failed.', ['exception' => $exception::class]);
            $this->error('RAG audit could not be completed. Database details were omitted.');

            return self::FAILURE;
        }
    }

    /** @param Collection<int, object> $rows
     * @return array<string, int>
     */
    private function countBy($rows, string $field): array
    {
        return $rows->countBy($field)->all();
    }
}
