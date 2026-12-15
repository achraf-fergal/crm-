<?php

namespace App\Services\Chatbot\RagEvaluation;

use InvalidArgumentException;

/** Pure, offline metrics and vector ranking for the versioned RAG evaluation set. */
class SemanticRetrievalEvaluator
{
    /**
     * @param  array<int, int|float>  $left
     * @param  array<int, int|float>  $right
     */
    public function cosineSimilarity(array $left, array $right): float
    {
        $this->validateVector($left, 'left');
        $this->validateVector($right, 'right');

        if (count($left) !== count($right)) {
            throw new InvalidArgumentException('Vectors must have the same dimension.');
        }

        $leftScale = max(array_map(static fn (int|float $value): float => abs((float) $value), $left));
        $rightScale = max(array_map(static fn (int|float $value): float => abs((float) $value), $right));
        if ($leftScale === 0.0 || $rightScale === 0.0) {
            throw new InvalidArgumentException('Zero vectors do not have a cosine similarity.');
        }

        $dotProduct = 0.0;
        $leftNorm = 0.0;
        $rightNorm = 0.0;

        foreach ($left as $index => $value) {
            $leftValue = (float) $value / $leftScale;
            $rightValue = (float) $right[$index] / $rightScale;
            $dotProduct += $leftValue * $rightValue;
            $leftNorm += $leftValue ** 2;
            $rightNorm += $rightValue ** 2;
        }

        $denominator = sqrt($leftNorm) * sqrt($rightNorm);
        $similarity = $dotProduct / $denominator;
        if (! is_finite($dotProduct) || ! is_finite($denominator) || ! is_finite($similarity)) {
            throw new InvalidArgumentException('Vector values exceed the supported numeric range.');
        }

        return max(-1.0, min(1.0, $similarity));
    }

    /**
     * Rank document vectors by descending cosine similarity. Exact score ties
     * use the document ID in ascending bytewise order for deterministic output.
     *
     * @param  array<int, int|float>  $queryVector
     * @param  array<string, array<int, int|float>>  $documentVectors
     * @param  float|null  $minimumSimilarity  Inclusive cosine score threshold.
     * @return array<int, array{document_id: string, cosine_similarity: float}>
     */
    public function rankDocuments(array $queryVector, array $documentVectors, ?float $minimumSimilarity = null): array
    {
        if ($minimumSimilarity !== null && (! is_finite($minimumSimilarity) || $minimumSimilarity < -1 || $minimumSimilarity > 1)) {
            throw new InvalidArgumentException('Minimum similarity must be between -1 and 1.');
        }

        $ranked = [];

        foreach ($documentVectors as $documentId => $documentVector) {
            if (! is_string($documentId) || $documentId === '') {
                throw new InvalidArgumentException('Document IDs must be nonempty strings.');
            }

            $similarity = $this->cosineSimilarity($queryVector, $documentVector);
            if ($minimumSimilarity !== null && $similarity < $minimumSimilarity) {
                continue;
            }

            $ranked[] = [
                'document_id' => $documentId,
                'cosine_similarity' => $similarity,
            ];
        }

        usort($ranked, static function (array $left, array $right): int {
            $byScore = $right['cosine_similarity'] <=> $left['cosine_similarity'];

            return $byScore !== 0 ? $byScore : strcmp($left['document_id'], $right['document_id']);
        });

        return $ranked;
    }

    /**
     * Evaluate explicit precomputed rankings. Every semantic/abstention query
     * must be present; an empty list means retrieval ran and returned no results.
     *
     * @param  array<string, mixed>  $dataset
     * @param  array<string, array<int, array{document_id: string, cosine_similarity: int|float}>>  $rankings
     * @param  array{model: string, dimension: int, input_format: string, usage_metadata?: array<string, mixed>|null, vectors_sha256?: string|null, minimum_similarity?: float|null}  $embedding
     * @return array<string, mixed>
     */
    public function evaluate(array $dataset, array $rankings, array $embedding, bool $allowUnknownRetrievedDocuments = false): array
    {
        $documents = $dataset['documents'] ?? null;
        if (! is_array($documents) || ! array_is_list($documents) || $documents === []) {
            throw new InvalidArgumentException('Dataset must contain a nonempty documents list.');
        }

        $corpusDocumentIds = [];
        foreach ($documents as $document) {
            $documentId = is_array($document) ? ($document['document_id'] ?? null) : null;
            if (! is_string($documentId) || $documentId === '' || isset($corpusDocumentIds[$documentId])) {
                throw new InvalidArgumentException('Corpus document IDs must be unique nonempty strings.');
            }
            $corpusDocumentIds[$documentId] = true;
        }

        $questions = $dataset['questions'] ?? null;
        if (! is_array($questions) || ! array_is_list($questions) || $questions === []) {
            throw new InvalidArgumentException('Dataset must contain a nonempty questions list.');
        }

        $model = $embedding['model'] ?? null;
        $dimension = $embedding['dimension'] ?? null;
        $inputFormat = $embedding['input_format'] ?? null;
        $minimumSimilarity = $embedding['minimum_similarity'] ?? null;
        if (! is_string($model) || trim($model) === '' || ! is_int($dimension) || $dimension < 1
            || ! is_string($inputFormat) || trim($inputFormat) === ''
            || ($minimumSimilarity !== null && ! is_int($minimumSimilarity) && ! is_float($minimumSimilarity))) {
            throw new InvalidArgumentException('Embedding model, positive dimension, and input format are required.');
        }
        if ($minimumSimilarity !== null && (! is_finite((float) $minimumSimilarity) || $minimumSimilarity < -1 || $minimumSimilarity > 1)) {
            throw new InvalidArgumentException('Minimum similarity must be between -1 and 1.');
        }

        $questionIds = [];
        $retrievalQuestionIds = [];
        $questionById = [];
        foreach ($questions as $question) {
            if (! is_array($question) || ! is_string($question['id'] ?? null) || $question['id'] === '') {
                throw new InvalidArgumentException('Every question must have a nonempty stable ID.');
            }

            $id = $question['id'];
            if (isset($questionIds[$id])) {
                throw new InvalidArgumentException("Duplicate question ID: {$id}.");
            }
            $questionIds[$id] = true;
            $questionById[$id] = $question;

            $mode = $question['retrieval_mode'] ?? null;
            if (! in_array($mode, ['semantic', 'sql', 'abstain'], true)) {
                throw new InvalidArgumentException("Question {$id} has an invalid retrieval mode.");
            }

            $relevantIds = $question['relevant_document_ids'] ?? null;
            if (! is_array($relevantIds) || ! array_is_list($relevantIds)) {
                throw new InvalidArgumentException("Question {$id} must define relevant_document_ids as a list.");
            }
            foreach ($relevantIds as $documentId) {
                if (! is_string($documentId) || $documentId === '' || ! isset($corpusDocumentIds[$documentId])) {
                    throw new InvalidArgumentException("Question {$id} has an invalid relevant document ID.");
                }
            }
            if (count(array_unique($relevantIds)) !== count($relevantIds)) {
                throw new InvalidArgumentException("Question {$id} contains duplicate relevant document IDs.");
            }

            $isNegative = $question['is_negative'] ?? null;
            $validMode = match ($mode) {
                'semantic' => $relevantIds !== [] && $isNegative === false,
                'abstain' => $relevantIds === [] && $isNegative === true,
                'sql' => $relevantIds === [] && $isNegative === false,
            };
            if (! $validMode) {
                throw new InvalidArgumentException("Question {$id} has inconsistent retrieval mode, relevance, or negative label.");
            }
            if ($mode !== 'sql') {
                $retrievalQuestionIds[$id] = true;
            }
        }

        if (array_diff_key($retrievalQuestionIds, $rankings) !== [] || array_diff_key($rankings, $retrievalQuestionIds) !== []) {
            throw new InvalidArgumentException('Rankings must explicitly include every semantic/abstention question and no SQL-routed question.');
        }

        foreach ($rankings as $questionId => $ranking) {
            if (! is_array($ranking) || ! array_is_list($ranking)) {
                throw new InvalidArgumentException("Ranking for {$questionId} must be a list.");
            }
        }

        $positiveCount = 0;
        $negativeCount = 0;
        $top1Hits = 0;
        $hit3 = 0;
        $recall3 = 0.0;
        $recall5 = 0.0;
        $precision5 = 0.0;
        $reciprocalRank5 = 0.0;
        $ndcg5 = 0.0;
        $negativeEmptyHits = 0;
        $resultRecords = [];
        $emptySearchResultQuestionIds = [];

        foreach ($retrievalQuestionIds as $id => $_) {
            $question = $questionById[$id];
            $relevant = array_fill_keys($question['relevant_document_ids'], true);
            $ranked = $this->normalizeRanking($rankings[$id], $id, $corpusDocumentIds, $allowUnknownRetrievedDocuments);
            $rankedIds = array_column($ranked, 'document_id');
            if ($rankedIds === []) {
                $emptySearchResultQuestionIds[] = $id;
            }

            if ($question['retrieval_mode'] === 'semantic') {
                $positiveCount++;
                if (isset($relevant[$rankedIds[0] ?? ''])) {
                    $top1Hits++;
                }
                if (array_intersect(array_keys($relevant), array_slice($rankedIds, 0, 3)) !== []) {
                    $hit3++;
                }
                $relevantIds = array_keys($relevant);
                $recall3 += count(array_intersect($relevantIds, array_slice($rankedIds, 0, 3))) / count($relevant);
                $recall5 += count(array_intersect($relevantIds, array_slice($rankedIds, 0, 5))) / count($relevant);
                $reciprocalRank5 += $this->reciprocalRank($relevant, array_slice($rankedIds, 0, 5));
                $ndcg5 += $this->ndcgAtFive($relevant, $rankedIds);
            } else {
                $negativeCount++;
                if ($rankedIds === []) {
                    $negativeEmptyHits++;
                }
            }

            if ($question['retrieval_mode'] === 'semantic') {
                $precision5 += count(array_intersect(array_keys($relevant), array_slice($rankedIds, 0, 5))) / 5;
            }
            $resultRecords[$id] = $ranked;
        }

        $questionCount = count($questions);
        $retrievalQuestionCount = count($retrievalQuestionIds);
        $usage = $embedding['usage_metadata'] ?? null;
        $sqlRoutedQuestionIds = array_values(array_keys(array_filter($questionById, static fn (array $question): bool => $question['retrieval_mode'] === 'sql')));

        return [
            'dataset_version' => $dataset['dataset_version'] ?? 'unspecified',
            'corpus_version' => $dataset['corpus_version'] ?? 'unspecified',
            'dataset_sha256' => hash('sha256', json_encode($dataset, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR)),
            'corpus_sha256' => hash('sha256', json_encode($dataset['documents'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR)),
            'vector_input_sha256' => $embedding['vectors_sha256'] ?? null,
            'embedding_model' => $model,
            'embedding_dimension' => $dimension,
            'input_format' => $inputFormat,
            'minimum_similarity' => $minimumSimilarity,
            'evaluated_at' => now()->toIso8601String(),
            'question_count' => $questionCount,
            'retrieval_question_count' => count($retrievalQuestionIds),
            'sql_routed_question_count' => count($sqlRoutedQuestionIds),
            'sql_routed_question_ids' => $sqlRoutedQuestionIds,
            'positive_question_count' => $positiveCount,
            'negative_question_count' => $negativeCount,
            'missing_query_vector_question_ids' => [],
            'missing_document_vector_ids' => [],
            'empty_search_result_count' => count($emptySearchResultQuestionIds),
            'empty_search_result_question_ids' => $emptySearchResultQuestionIds,
            'metrics' => [
                'hit_rate_at_1' => $positiveCount === 0 ? 0.0 : $top1Hits / $positiveCount,
                'hit_rate_at_3' => $positiveCount === 0 ? 0.0 : $hit3 / $positiveCount,
                'top1_accuracy' => $positiveCount === 0 ? 0.0 : $top1Hits / $positiveCount,
                'recall_at_3' => $positiveCount === 0 ? 0.0 : $recall3 / $positiveCount,
                'recall_at_5' => $positiveCount === 0 ? 0.0 : $recall5 / $positiveCount,
                // Precision uses five slots per positive semantic query; absent ranks count as non-relevant.
                'precision_at_5' => $positiveCount === 0 ? 0.0 : $precision5 / $positiveCount,
                'mrr_at_5' => $positiveCount === 0 ? 0.0 : $reciprocalRank5 / $positiveCount,
                'ndcg_at_5' => $positiveCount === 0 ? 0.0 : $ndcg5 / $positiveCount,
                'negative_empty_result_accuracy' => $negativeCount === 0 ? 0.0 : $negativeEmptyHits / $negativeCount,
            ],
            'actual_cost' => ['status' => 'unknown', 'amount' => null, 'currency' => null],
            'usage_metadata' => $usage,
            'results' => $resultRecords,
        ];
    }

    /** @param array<int, mixed> $vector */
    private function validateVector(array $vector, string $name): void
    {
        if (! array_is_list($vector) || $vector === []) {
            throw new InvalidArgumentException("The {$name} vector must be a nonempty list.");
        }

        foreach ($vector as $value) {
            if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value)) {
                throw new InvalidArgumentException("The {$name} vector contains an invalid value.");
            }
        }
    }

    /** @param array<int, array<string, mixed>> $ranking
     * @param  array<string, true>  $corpusDocumentIds
     * @return array<int, array{document_id: string, cosine_similarity: float}>
     */
    private function normalizeRanking(array $ranking, string $questionId, array $corpusDocumentIds, bool $allowUnknownDocumentIds = false): array
    {
        $normalized = [];
        $seen = [];
        $previousScore = null;
        $previousId = null;
        foreach ($ranking as $item) {
            $documentId = is_array($item) ? ($item['document_id'] ?? null) : null;
            if (! is_string($documentId) || $documentId === ''
                || (! $allowUnknownDocumentIds && ! isset($corpusDocumentIds[$documentId]))
                || isset($seen[$documentId])) {
                throw new InvalidArgumentException("Ranking for {$questionId} has an invalid or duplicate document ID.");
            }
            $seen[$documentId] = true;
            $score = $item['cosine_similarity'] ?? null;
            if ((! is_int($score) && ! is_float($score)) || ! is_finite((float) $score) || $score < -1 || $score > 1) {
                throw new InvalidArgumentException("Ranking for {$questionId} has an invalid cosine score.");
            }
            $score = (float) $score;
            if ($previousScore !== null && ($score > $previousScore || ($score === $previousScore && strcmp($documentId, $previousId) < 0))) {
                throw new InvalidArgumentException("Ranking for {$questionId} is not in deterministic cosine order.");
            }
            $previousScore = $score;
            $previousId = $documentId;
            $normalized[] = ['document_id' => $documentId, 'cosine_similarity' => $score];
        }

        return $normalized;
    }

    /** @param array<string, true> $relevant
     * @param  array<int, string>  $rankedIds
     */
    private function reciprocalRank(array $relevant, array $rankedIds): float
    {
        foreach ($rankedIds as $index => $documentId) {
            if (isset($relevant[$documentId])) {
                return 1 / ($index + 1);
            }
        }

        return 0.0;
    }

    /** @param array<string, true> $relevant
     * @param  list<string>  $rankedIds
     */
    private function ndcgAtFive(array $relevant, array $rankedIds): float
    {
        $dcg = 0.0;
        foreach (array_slice($rankedIds, 0, 5) as $index => $documentId) {
            if (isset($relevant[$documentId])) {
                $dcg += 1 / log($index + 2, 2);
            }
        }
        $idealRelevantCount = min(5, count($relevant));
        $idealDcg = 0.0;
        for ($index = 0; $index < $idealRelevantCount; $index++) {
            $idealDcg += 1 / log($index + 2, 2);
        }

        return $idealDcg === 0.0 ? 0.0 : $dcg / $idealDcg;
    }
}
