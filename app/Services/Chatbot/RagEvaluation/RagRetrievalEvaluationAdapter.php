<?php

namespace App\Services\Chatbot\RagEvaluation;

use App\Services\Chatbot\PublicKnowledgeDocumentBuilder;
use App\Services\Chatbot\Rag\RagCandidateRevalidationService;
use App\Services\Chatbot\Rag\RagSemanticVectorSearchService;
use InvalidArgumentException;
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
        $questions = $dataset['questions'] ?? null;
        if (! is_array($questions) || ! array_is_list($questions) || $questions === []) {
            throw new InvalidArgumentException('Evaluation cases must contain a nonempty questions list.');
        }
        foreach ($questions as $question) {
            if (! is_array($question) || ! is_string($question['id'] ?? null) || ! is_string($question['retrieval_mode'] ?? null)) {
                throw new InvalidArgumentException('Evaluation question metadata is invalid.');
            }
            if ($question['retrieval_mode'] !== 'sql' && ($question['relevance_reviewed'] ?? false) !== true) {
                throw new InvalidArgumentException("Question {$question['id']} relevance labels are not human-reviewed.");
            }
        }

        $currentDocuments = iterator_to_array($this->documents->iterateEligibleDocuments(), false);
        $corpusDocuments = [];
        foreach ($currentDocuments as $document) {
            $corpusDocuments[$document['document_key']] = [
                'document_id' => $document['document_key'],
                'document_type' => $document['document_type'],
                'content' => $document['content'],
            ];
        }

        $rawRankings = [];
        $eligibleRankings = [];
        $candidateDiagnostics = [];
        foreach ($questions as $question) {
            if ($question['retrieval_mode'] === 'sql') {
                continue;
            }
            if (! is_string($question['question'] ?? null) || trim($question['question']) === '') {
                throw new InvalidArgumentException("Question {$question['id']} has no query text.");
            }

            $raw = $this->retrieval->search($question['question'], $topK);
            $rankedRaw = [];
            foreach (array_values($raw) as $index => $candidate) {
                $candidate['raw_rank'] = $index + 1;
                $rankedRaw[] = $candidate;
                $key = $candidate['document_key'] ?? null;
                if (is_string($key) && $key !== '' && ! isset($corpusDocuments[$key])) {
                    $corpusDocuments[$key] = ['document_id' => $key, 'document_type' => $candidate['document_type'] ?? 'unknown'];
                }
            }
            $decisions = $this->revalidation->evaluateCandidates($rankedRaw);
            $rawRankings[$question['id']] = $this->metricRanking($rankedRaw);
            $eligibleRankings[$question['id']] = $this->metricRanking(array_values(array_filter(
                $decisions,
                static fn (array $decision): bool => $decision['eligible'],
            )));
            $candidateDiagnostics[$question['id']] = $decisions;
        }

        $evaluationDataset = [
            'dataset_version' => $dataset['dataset_revision'] ?? 'unreviewed-revision',
            'corpus_version' => 'live-sqlite-public-snapshot',
            'documents' => array_values($corpusDocuments),
            'questions' => $questions,
        ];
        $embeddingMetadata = [
            'model' => (string) config('chatbot-rag.gemini_embedding_2.model', 'gemini-embedding-2'),
            'dimension' => 1536,
            'input_format' => (string) config('chatbot-rag.gemini_embedding_2.query_format_version', 'gemini-embedding-2-query-v1'),
        ];

        return [
            'dataset_revision' => $dataset['dataset_revision'] ?? null,
            'sqlite_public_document_snapshot_sha256' => hash('sha256', json_encode($currentDocuments, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)),
            'retrieval_configuration' => [
                'embedding_model' => $embeddingMetadata['model'],
                'embedding_dimension' => $embeddingMetadata['dimension'],
                'profile_key' => config('chatbot-rag.semantic_search.profile_key'),
                'top_k' => $topK,
            ],
            'raw_vector_retrieval' => $this->evaluator->evaluate($evaluationDataset, $rawRankings, $embeddingMetadata),
            'post_sql_revalidation' => $this->evaluator->evaluate($evaluationDataset, $eligibleRankings, $embeddingMetadata),
            'candidate_decisions' => $candidateDiagnostics,
            'relevance_labels_reviewed' => true,
        ];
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
