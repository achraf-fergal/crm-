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

        $dotProduct = 0.0;
        $leftNorm = 0.0;
        $rightNorm = 0.0;

        foreach ($left as $index => $value) {
            $leftValue = (float) $value;
            $rightValue = (float) $right[$index];
            $dotProduct += $leftValue * $rightValue;
            $leftNorm += $leftValue ** 2;
            $rightNorm += $rightValue ** 2;
        }

        if ($leftNorm === 0.0 || $rightNorm === 0.0) {
            throw new InvalidArgumentException('Zero vectors do not have a cosine similarity.');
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
     * Evaluate precomputed rankings. Missing question rankings mean no results;
     * lists shorter than k are valid and are padded conceptually for Precision@k.
     *
     * @param  array<string, mixed>  $dataset
     * @param  array<string, array<int, string|array{document_id: string, cosine_similarity?: int|float}>>  $rankings
     * @param  array{model: string, dimension: int, input_format: string, usage_metadata?: array<string, mixed>|null, vectors_sha256?: string|null, minimum_similarity?: float|null}  $embedding
     * @return array<string, mixed>
     */
    public function evaluate(array $dataset, array $rankings, array $embedding): array
    {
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
        foreach ($questions as $question) {
            if (! is_array($question) || ! is_string($question['id'] ?? null) || $question['id'] === '') {
                throw new InvalidArgumentException('Every question must have a nonempty stable ID.');
            }

            $id = $question['id'];
            if (isset($questionIds[$id])) {
                throw new InvalidArgumentException("Duplicate question ID: {$id}.");
            }
            $questionIds[$id] = true;

            $relevantIds = $question['relevant_document_ids'] ?? null;
            if (! is_array($relevantIds) || ! array_is_list($relevantIds)) {
                throw new InvalidArgumentException("Question {$id} must define relevant_document_ids as a list.");
            }
            foreach ($relevantIds as $documentId) {
                if (! is_string($documentId) || $documentId === '') {
                    throw new InvalidArgumentException("Question {$id} has an invalid relevant document ID.");
                }
            }

            if (($question['is_negative'] ?? null) !== ($relevantIds === [])) {
                throw new InvalidArgumentException("Question {$id} has inconsistent negative-question labeling.");
            }
        }

        foreach ($rankings as $questionId => $ranking) {
            if (! isset($questionIds[$questionId])) {
                throw new InvalidArgumentException("Ranking references unknown question ID: {$questionId}.");
            }
            if (! is_array($ranking) || ! array_is_list($ranking)) {
                throw new InvalidArgumentException("Ranking for {$questionId} must be a list.");
            }
        }

        $positiveCount = 0;
        $negativeCount = 0;
        $top1Hits = 0;
        $recall3 = 0.0;
        $recall5 = 0.0;
        $precision5 = 0.0;
        $reciprocalRank5 = 0.0;
        $negativeEmptyHits = 0;
        $resultRecords = [];

        foreach ($questions as $question) {
            $id = $question['id'];
            $relevant = array_fill_keys($question['relevant_document_ids'], true);
            $ranked = $this->normalizeRanking($rankings[$id] ?? [], $id);
            $rankedIds = array_column($ranked, 'document_id');

            if ($relevant !== []) {
                $positiveCount++;
                if (isset($relevant[$rankedIds[0] ?? ''])) {
                    $top1Hits++;
                }
                $relevantIds = array_keys($relevant);
                $recall3 += count(array_intersect($relevantIds, array_slice($rankedIds, 0, 3))) / count($relevant);
                $recall5 += count(array_intersect($relevantIds, array_slice($rankedIds, 0, 5))) / count($relevant);
                $reciprocalRank5 += $this->reciprocalRank($relevant, array_slice($rankedIds, 0, 5));
            } else {
                $negativeCount++;
                if ($rankedIds === []) {
                    $negativeEmptyHits++;
                }
            }

            $precision5 += count(array_intersect(array_keys($relevant), array_slice($rankedIds, 0, 5))) / 5;
            $resultRecords[$id] = $ranked;
        }

        $questionCount = count($questions);
        $usage = $embedding['usage_metadata'] ?? null;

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
            'positive_question_count' => $positiveCount,
            'negative_question_count' => $negativeCount,
            'metrics' => [
                'top1_accuracy' => $positiveCount === 0 ? 0.0 : $top1Hits / $positiveCount,
                'recall_at_3' => $positiveCount === 0 ? 0.0 : $recall3 / $positiveCount,
                'recall_at_5' => $positiveCount === 0 ? 0.0 : $recall5 / $positiveCount,
                'precision_at_5' => $precision5 / $questionCount,
                'mrr_at_5' => $positiveCount === 0 ? 0.0 : $reciprocalRank5 / $positiveCount,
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

    /** @param array<int, string|array<string, mixed>> $ranking
     * @return array<int, array{document_id: string, cosine_similarity?: float}>
     */
    private function normalizeRanking(array $ranking, string $questionId): array
    {
        $normalized = [];
        $seen = [];
        foreach ($ranking as $item) {
            $documentId = is_string($item) ? $item : ($item['document_id'] ?? null);
            if (! is_string($documentId) || $documentId === '' || isset($seen[$documentId])) {
                throw new InvalidArgumentException("Ranking for {$questionId} has an invalid or duplicate document ID.");
            }
            $seen[$documentId] = true;
            $record = ['document_id' => $documentId];
            if (is_array($item) && array_key_exists('cosine_similarity', $item)) {
                $score = $item['cosine_similarity'];
                if ((! is_int($score) && ! is_float($score)) || ! is_finite((float) $score)) {
                    throw new InvalidArgumentException("Ranking for {$questionId} has an invalid cosine score.");
                }
                $record['cosine_similarity'] = (float) $score;
            }
            $normalized[] = $record;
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
}
