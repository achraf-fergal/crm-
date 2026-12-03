<?php

namespace App\Console\Commands;

use App\Services\Chatbot\Rag\RagCandidateRevalidationService;
use App\Services\Chatbot\Rag\RagRuntimeAccessException;
use App\Services\Chatbot\Rag\RagSemanticVectorSearchService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ChatbotRagSearch extends Command
{
    protected $signature = 'chatbot:rag:search {question : Semantic question to search against public CRM knowledge} {--limit= : Result count between 1 and the configured maximum}';

    protected $description = 'Run standalone read-only semantic search through the restricted RAG runtime connection.';

    public function handle(
        RagSemanticVectorSearchService $search,
        RagCandidateRevalidationService $revalidator,
    ): int {
        $limitOption = $this->option('limit');
        $limit = null;
        if ($limitOption !== null) {
            $limit = filter_var($limitOption, FILTER_VALIDATE_INT);
            if ($limit === false) {
                $this->error('The result limit must be an integer within the configured range.');

                return self::INVALID;
            }
        }

        try {
            $candidates = $search->search((string) $this->argument('question'), $limit);
            $eligibleCandidates = $revalidator->filterEligible($candidates);
        } catch (RagRuntimeAccessException $exception) {
            Log::warning('Standalone RAG semantic search was blocked by runtime access validation.');
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable $exception) {
            Log::warning('Standalone RAG semantic search failed.', ['exception' => $exception::class]);
            $this->error('Semantic search is unavailable. Provider or database details were omitted.');

            return self::FAILURE;
        }

        $this->line(sprintf(
            'SQLite revalidation accepted %d of %d semantic candidates.',
            count($eligibleCandidates),
            count($candidates),
        ));
        if ($eligibleCandidates === []) {
            $this->line('No currently eligible candidates were found.');

            return self::SUCCESS;
        }

        $this->table(
            ['Document', 'Type', 'SQLite source ID', 'Cosine similarity'],
            array_map(static fn (array $candidate): array => [
                $candidate['document_key'],
                $candidate['document_type'],
                $candidate['source_id'],
                number_format($candidate['similarity'], 6, '.', ''),
            ], $eligibleCandidates),
        );

        return self::SUCCESS;
    }
}
