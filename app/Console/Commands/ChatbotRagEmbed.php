<?php

namespace App\Console\Commands;

use App\Models\Rag\PublicKnowledgeDocument;
use App\Models\Rag\RagEmbeddingProfile;
use App\Services\Chatbot\PublicKnowledgeDocumentBuilder;
use App\Services\Chatbot\Rag\GeminiEmbedding2InputFormatter;
use App\Services\Chatbot\Rag\GeminiEmbeddingClient;
use App\Services\Chatbot\Rag\RagDocumentService;
use App\Services\Chatbot\Rag\RagEmbeddingResponseValidator;
use App\Services\Chatbot\Rag\RagEmbeddingService;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ChatbotRagEmbed extends Command
{
    protected $signature = 'chatbot:rag:embed
                            {--limit=100 : Maximum number of documents in this run (1-100)}
                            {--batch-size=10 : Number of inputs per Gemini request (1-100)}
                            {--profile= : Active RAG profile key}
                            {--document= : Embed only this exact stored document key}
                            {--retry-failed : Retry documents marked failed}
                            {--dry-run : Report candidates without calling Gemini}';

    protected $description = 'Generate and store Gemini Embedding 2 vectors for a bounded set.';

    public function handle(
        PublicKnowledgeDocumentBuilder $builder,
        GeminiEmbedding2InputFormatter $formatter,
        GeminiEmbeddingClient $client,
        RagDocumentService $documents,
        RagEmbeddingResponseValidator $validator,
        RagEmbeddingService $embeddings,
    ): int {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT);
        $batchSize = filter_var($this->option('batch-size'), FILTER_VALIDATE_INT);
        if ($limit === false || $limit < 1 || $limit > 100 || $batchSize === false || $batchSize < 1 || $batchSize > 100) {
            $this->error('Embedding limit and batch size must be between 1 and 100.');

            return self::INVALID;
        }

        $profileQuery = RagEmbeddingProfile::query()->where('status', 'active');
        if ($this->option('profile')) {
            $profileQuery->whereKey($this->option('profile'));
        }
        $profile = $profileQuery->first();
        if (! $profile) {
            $this->error('The requested active RAG embedding profile was not found.');

            return self::FAILURE;
        }

        $statuses = $this->option('retry-failed') ? ['pending', 'failed'] : ['pending'];
        $candidates = PublicKnowledgeDocument::query()
            ->where('current_profile_key', $profile->profile_key)
            ->where('is_eligible', true)
            ->whereIn('index_status', $statuses)
            ->when($this->option('document'), fn ($query) => $query->where('document_key', $this->option('document')))
            ->orderBy('document_key')
            ->limit($limit)
            ->get();

        if ($this->option('dry-run')) {
            $this->info('Dry run: '.$candidates->count().' documents are eligible for an embedding request.');

            return self::SUCCESS;
        }

        $connection = DB::connection(config('chatbot-rag.connection'));
        if ($connection->getDriverName() === 'pgsql' && ! $this->acquireEmbeddingLock($connection)) {
            $this->warn('Another RAG embedding run is already active.');

            return self::SUCCESS;
        }

        try {
            $prepared = [];
            foreach ($candidates as $storedDocument) {
                $source = $builder->buildForCandidate($storedDocument->document_key);
                if (! $source) {
                    $documents->markInactive($storedDocument->document_key);

                    continue;
                }

                $sourceInput = $formatter->formatDocument($source['title'], $source['content'], $profile->document_format_version);
                $sourceHash = hash('sha256', $sourceInput);
                if (! hash_equals((string) $storedDocument->content_hash, $source['content_hash'])
                    || ! hash_equals((string) $storedDocument->embedding_input_hash, $sourceHash)) {
                    $storedDocument = $documents->upsertCurrentCandidate($storedDocument->document_key, $profile->profile_key);
                    if (! $storedDocument) {
                        continue;
                    }
                    if ($storedDocument->index_status === 'indexed') {
                        continue;
                    }
                    $sourceInput = $formatter->formatDocument($source['title'], $source['content'], $profile->document_format_version);
                    $sourceHash = hash('sha256', $sourceInput);
                }

                $prepared[] = [
                    'document_key' => $storedDocument->document_key,
                    'input_hash' => $sourceHash,
                    'input' => $sourceInput,
                ];
            }

            $succeeded = 0;
            $failed = 0;
            $stateUpdateFailures = 0;
            foreach (array_chunk($prepared, $batchSize) as $batch) {
                try {
                    $vectors = $client->generate(
                        array_column($batch, 'input'),
                        $profile->dimensions,
                        $profile->model,
                    );
                    $vectors = $validator->validate($vectors, count($batch), $profile->dimensions);
                } catch (Throwable $exception) {
                    Log::warning('RAG embedding provider request failed.', ['exception' => $exception::class]);
                    foreach ($batch as $candidate) {
                        try {
                            $embeddings->markFailed($candidate['document_key'], $profile->profile_key, $candidate['input_hash'], 'gemini_request_failed');
                            $failed++;
                        } catch (Throwable $staleException) {
                            Log::warning('Failed to persist a RAG embedding failure state.', ['exception' => $staleException::class]);
                            $stateUpdateFailures++;
                        }
                    }

                    continue;
                }

                foreach ($batch as $index => $candidate) {
                    try {
                        $saved = $embeddings->storeGeneratedEmbedding(
                            $candidate['document_key'],
                            $profile->profile_key,
                            $candidate['input_hash'],
                            $vectors[$index],
                        );
                        if ($saved->status === 'indexed') {
                            $succeeded++;
                        }
                    } catch (Throwable $exception) {
                        Log::warning('RAG embedding save failed.', ['exception' => $exception::class]);
                        try {
                            $embeddings->markFailed($candidate['document_key'], $profile->profile_key, $candidate['input_hash'], 'embedding_save_failed');
                            $failed++;
                        } catch (Throwable $staleException) {
                            Log::warning('Failed to persist a RAG embedding failure state.', ['exception' => $staleException::class]);
                            $stateUpdateFailures++;
                        }
                    }
                }
            }

            $this->line("Embedding results: indexed {$succeeded}, failed {$failed}, state update failures {$stateUpdateFailures}, skipped ".($candidates->count() - count($prepared)).'.');

            return $failed === 0 && $stateUpdateFailures === 0 ? self::SUCCESS : self::FAILURE;
        } finally {
            if ($connection->getDriverName() === 'pgsql') {
                $connection->selectOne("SELECT pg_advisory_unlock(hashtext('chatbot-rag-embedding')) AS released");
            }
        }
    }

    private function acquireEmbeddingLock(Connection $connection): bool
    {
        return (bool) ($connection->selectOne("SELECT pg_try_advisory_lock(hashtext('chatbot-rag-embedding')) AS acquired")->acquired ?? false);
    }
}
