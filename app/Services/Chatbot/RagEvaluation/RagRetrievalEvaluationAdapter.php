<?php

namespace App\Services\Chatbot\RagEvaluation;

use App\Services\Chatbot\PublicKnowledgeDocumentBuilder;
use App\Services\Chatbot\Rag\RagCandidateRevalidationService;
use App\Services\Chatbot\Rag\RagSemanticVectorSearchService;
use InvalidArgumentException;
use LogicException;
use RuntimeException;

/** Opt-in evaluation wrapper around the production retrieval and SQLite validation path. */
final class RagRetrievalEvaluationAdapter
{
    public function __construct(
        private readonly RagSemanticVectorSearchService $retrieval,
        private readonly RagCandidateRevalidationService $revalidation,
        private readonly PublicKnowledgeDocumentBuilder $documents,
        private readonly SemanticRetrievalEvaluator $evaluator,
    ) {}

    /**
     * Run against current public SQLite documents and the existing live retriever.
     * Every semantic relevance label must have explicit human review before opting in.
     *
     * @param  array<string, mixed>  $dataset  A case set containing questions and reviewed relevance keys.
     * @return array<string, mixed> Metrics and identifier/hash diagnostics only; never document content.
     */
    public function evaluateLive(array $dataset, bool $liveOptIn, int $topK = 5): array
    {
        if (! $liveOptIn) {
            throw new RuntimeException('Live retrieval evaluation requires explicit opt-in.');
        }

        $datasetRevision = $dataset['dataset_revision'] ?? null;
        if (! is_string($datasetRevision) || trim($datasetRevision) === '') {
            throw new InvalidArgumentException('Evaluation dataset_revision must be a nonempty string.');
        }
        $this->validateTopK($topK);

        $currentDocuments = $this->currentPublicSnapshot();
        $corpusDocuments = [];
        foreach ($currentDocuments as $document) {
            $corpusDocuments[] = [
                'document_id' => $document['document_key'],
                'document_type' => $document['document_type'],
                'content' => $document['content'],
            ];
        }

        $questions = $dataset['questions'] ?? null;
        if (! is_array($questions) || ! array_is_list($questions) || $questions === []) {
            throw new InvalidArgumentException('Evaluation cases must contain a nonempty questions list.');
        }
        $retrievalQuestionCount = 0;
        $offlineRankings = [];
        $maximumQuestionCharacters = (int) config('chatbot-rag.semantic_search.maximum_query_characters', 4000);
        foreach ($questions as $question) {
            if (! is_array($question) || ! is_string($question['id'] ?? null) || trim($question['id']) === '') {
                throw new InvalidArgumentException('Evaluation question metadata is invalid.');
            }
            $mode = $question['retrieval_mode'] ?? null;
            if (! in_array($mode, ['semantic', 'abstain', 'sql'], true)) {
                throw new InvalidArgumentException("Question {$question['id']} has an invalid retrieval mode.");
            }
            if ($mode !== 'sql') {
                $retrievalQuestionCount++;
                if (! is_string($question['question'] ?? null) || trim($question['question']) === ''
                    || mb_strlen($question['question']) > $maximumQuestionCharacters) {
                    throw new InvalidArgumentException("Question {$question['id']} has invalid query text.");
                }
                if (($question['relevance_reviewed'] ?? false) !== true) {
                    throw new InvalidArgumentException("Question {$question['id']} relevance labels are not human-reviewed.");
                }
                $offlineRankings[$question['id']] = [];
            }
        }
        if ($retrievalQuestionCount === 0) {
            throw new InvalidArgumentException('Evaluation requires at least one semantic or abstention query.');
        }

        $evaluationDataset = [
            'dataset_version' => $datasetRevision,
            'corpus_version' => 'live-sqlite-public-snapshot',
            'documents' => $corpusDocuments,
            'questions' => $questions,
        ];
        $embeddingMetadata = [
            'model' => (string) config('chatbot-rag.gemini_embedding_2.model', 'gemini-embedding-2'),
            'dimension' => 1536,
            'input_format' => (string) config('chatbot-rag.gemini_embedding_2.query_format_version', 'gemini-embedding-2-query-v1'),
        ];

        // Offline validation validates unique IDs, modes, negative labels, and relevant keys before provider calls.
        $this->evaluator->evaluate($evaluationDataset, $offlineRankings, $embeddingMetadata);
        $corpusIds = array_fill_keys(array_column($corpusDocuments, 'document_id'), true);
        $initialSnapshotHash = $this->snapshotHash($currentDocuments);

        $rawRankings = [];
        $eligibleRankings = [];
        $candidateDiagnostics = [];
        foreach ($questions as $question) {
            if ($question['retrieval_mode'] === 'sql') {
                continue;
            }

            $raw = $this->retrieval->search($question['question'], $topK);
            $rankedRaw = [];
            foreach (array_values($raw) as $index => $candidate) {
                $candidate['raw_rank'] = $index + 1;
                $rankedRaw[] = $candidate;
            }
            $decisions = $this->revalidation->evaluateCandidates($rankedRaw);
            foreach ($decisions as $decision) {
                if (($decision['eligible'] ?? false) === true
                    && (! is_string($decision['document_key'] ?? null) || ! isset($corpusIds[$decision['document_key']]))) {
                    throw new LogicException('SQLite revalidation returned an eligible key outside the current public corpus.');
                }
            }

            $rawRankings[$question['id']] = $this->metricRanking($rankedRaw);
            $eligibleRankings[$question['id']] = $this->metricRanking(array_values(array_filter(
                $decisions,
                static fn (array $decision): bool => $decision['eligible'],
            )));
            $candidateDiagnostics[$question['id']] = $decisions;
        }

        $rawMetrics = $this->evaluator->evaluate($evaluationDataset, $rawRankings, $embeddingMetadata, true);
        $eligibleMetrics = $this->evaluator->evaluate($evaluationDataset, $eligibleRankings, $embeddingMetadata);
        $finalSnapshotHash = $this->snapshotHash($this->currentPublicSnapshot());
        if (! hash_equals($initialSnapshotHash, $finalSnapshotHash)) {
            return [
                'status' => 'snapshot_changed_during_evaluation',
                'valid' => false,
                'dataset_revision' => $datasetRevision,
                'sqlite_public_document_snapshot_sha256_before' => $initialSnapshotHash,
                'sqlite_public_document_snapshot_sha256_after' => $finalSnapshotHash,
            ];
        }

        return [
            'status' => 'completed',
            'valid' => true,
            'dataset_revision' => $datasetRevision,
            'sqlite_public_document_snapshot_sha256' => $initialSnapshotHash,
            'retrieval_configuration' => [
                'embedding_model' => $embeddingMetadata['model'],
                'embedding_dimension' => $embeddingMetadata['dimension'],
                'profile_key' => config('chatbot-rag.semantic_search.profile_key'),
                'top_k' => $topK,
            ],
            'raw_vector_retrieval' => $rawMetrics,
            'post_sql_revalidation' => $eligibleMetrics,
            'candidate_decisions' => $candidateDiagnostics,
            'relevance_labels_reviewed' => true,
        ];
    }

    /** @return list<array{document_key: string, document_type: string, content: string}> */
    private function currentPublicSnapshot(): array
    {
        $documents = iterator_to_array($this->documents->iterateEligibleDocuments(), false);
        $byKey = [];
        foreach ($documents as $document) {
            $key = $document['document_key'] ?? null;
            if (! is_string($key) || $key === '' || isset($byKey[$key])) {
                throw new InvalidArgumentException('Current SQLite public document snapshot contains invalid or duplicate keys.');
            }
            $byKey[$key] = [
                'document_key' => $key,
                'document_type' => $document['document_type'],
                'content' => $document['content'],
            ];
        }
        ksort($byKey, SORT_STRING);

        return array_values($byKey);
    }

    /** @param list<array{document_key: string, document_type: string, content: string}> $documents */
    private function snapshotHash(array $documents): string
    {
        return hash('sha256', json_encode($documents, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    private function validateTopK(int $topK): void
    {
        $configuredTopK = (int) config('chatbot-rag.semantic_search.top_k', 5);
        $maximumTopK = (int) config('chatbot-rag.semantic_search.maximum_top_k', 20);
        if ($maximumTopK < 1 || $configuredTopK < 1 || $configuredTopK > $maximumTopK || $topK < 1 || $topK > $maximumTopK) {
            throw new InvalidArgumentException('Evaluation topK is outside the configured retrieval bounds.');
        }
    }

    /** @param list<array<string, mixed>> $candidates
     * @return list<array{document_id: string, cosine_similarity: float}>
     */
    private function metricRanking(array $candidates): array
    {
        return array_map(static fn (array $candidate): array => [
            'document_id' => $candidate['document_key'],
            'cosine_similarity' => (float) $candidate['similarity'],
        ], $candidates);
    }
}
