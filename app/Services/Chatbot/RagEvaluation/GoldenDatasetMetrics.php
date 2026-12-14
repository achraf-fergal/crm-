<?php

namespace App\Services\Chatbot\RagEvaluation;

use InvalidArgumentException;

/** Deterministic retrieval and SQL metrics for JSONL golden records. */
class GoldenDatasetMetrics
{
    /**
     * @param  list<array<string, mixed>>  $records
     * @param  array<string, array{document_keys: list<string>, property_references: list<string>, sql_has_results: bool}>  $outcomes
     * @return array<string, mixed>
     */
    public function evaluate(array $records, array $outcomes, int $k): array
    {
        if ($k < 1 || $k > 100) {
            throw new InvalidArgumentException('K must be between 1 and 100.');
        }
        if (! array_is_list($records) || $records === [] || ($outcomes !== [] && array_is_list($outcomes))) {
            throw new InvalidArgumentException('Records must be a nonempty list and outcomes must be a question-ID map.');
        }

        $retrievalCount = $sqlCount = $negativeCount = $correctAbstentions = $falseAbstentions = 0;
        $recall = $precision = $hitRate = $mrr = $ndcg = $sqlCorrect = 0.0;
        $cases = [];
        $seen = [];

        foreach ($records as $record) {
            if (! is_array($record) || array_is_list($record)) {
                throw new InvalidArgumentException('Each Golden Dataset record must be an object.');
            }
            $id = $record['question_id'] ?? null;
            if (! is_string($id) || trim($id) === '' || isset($seen[$id]) || ! array_key_exists($id, $outcomes)) {
                throw new InvalidArgumentException('Dataset question IDs must be unique and have exactly one outcome.');
            }
            $seen[$id] = true;
            $expectedKeys = $this->validateUniqueList(
                $record['expected_relevant_crm_document_keys'] ?? null,
                "Expected document keys for {$id}",
                true,
            );
            foreach ($expectedKeys as $key) {
                $this->validateDocumentKey($key, "Expected document key for {$id}");
            }
            $sqlExpected = $this->validateUniqueList(
                $record['expected_property_references'] ?? null,
                "Expected property references for {$id}",
                true,
            );
            if (! is_bool($record['answerable'] ?? null)) {
                throw new InvalidArgumentException("Answerability for {$id} must be a boolean.");
            }

            $actual = $outcomes[$id];
            if (! is_array($actual) || array_is_list($actual)) {
                throw new InvalidArgumentException("Outcome for {$id} must be an object.");
            }
            $rankedAll = $this->validateUniqueList($actual['document_keys'] ?? null, "Actual document keys for {$id}", true);
            foreach ($rankedAll as $key) {
                $this->validateDocumentKey($key, "Actual document key for {$id}");
            }
            $actualReferences = $this->validateUniqueList(
                $actual['property_references'] ?? null,
                "Actual property references for {$id}",
                true,
            );
            $criteria = $record['expected_sql_criteria'] ?? null;
            if ($criteria !== null && (! is_array($criteria) || ($criteria !== [] && array_is_list($criteria)))) {
                throw new InvalidArgumentException("SQL criteria for {$id} must be an object or null.");
            }
            $isSql = is_array($criteria) && $criteria !== [];
            $sqlHasResults = $actual['sql_has_results'] ?? null;
            if (! is_bool($sqlHasResults)) {
                throw new InvalidArgumentException("SQL result presence for {$id} must be a boolean.");
            }
            $abstained = $isSql ? ! $sqlHasResults : $rankedAll === [];
            $ranked = array_slice($rankedAll, 0, $k);
            $relevant = array_fill_keys($expectedKeys, true);
            $hits = count(array_filter($ranked, static fn (string $key): bool => isset($relevant[$key])));
            $hasRelevant = ! $isSql && $expectedKeys !== [];
            $firstRank = null;
            foreach ($ranked as $index => $key) {
                if (isset($relevant[$key])) {
                    $firstRank = $index + 1;
                    break;
                }
            }

            $dcg = 0.0;
            $idcg = 0.0;
            if ($hasRelevant) {
                $retrievalCount++;
                $recall += $hits / count($expectedKeys);
                // Missing positions through K are non-relevant; denominator is always K.
                $precision += $hits / $k;
                $hitRate += $hits > 0 ? 1 : 0;
                $mrr += $firstRank === null ? 0 : 1 / $firstRank;
                foreach ($ranked as $index => $key) {
                    if (isset($relevant[$key])) {
                        $dcg += 1 / log($index + 2, 2);
                    }
                }
                $idealHits = min(count($expectedKeys), $k);
                for ($index = 0; $index < $idealHits; $index++) {
                    $idcg += 1 / log($index + 2, 2);
                }
                $ndcg += $idcg === 0.0 ? 0.0 : $dcg / $idcg;
            }

            $sqlExact = null;
            if ($isSql && in_array($record['expected_intent'] ?? null, ['property_lookup', 'property_search'], true)) {
                $sqlCount++;
                $sqlExact = $this->normalizedSet($sqlExpected) === $this->normalizedSet($actualReferences);
                $sqlCorrect += $sqlExact ? 1 : 0;
            }

            $answerable = $record['answerable'];
            $correctAbstention = $answerable ? null : $abstained;
            if (! $answerable) {
                $negativeCount++;
                $correctAbstentions += $abstained ? 1 : 0;
            } elseif ($abstained) {
                $falseAbstentions++;
            }

            $cases[$id] = [
                'retrieved_document_keys' => $ranked,
                'expected_relevant_document_keys' => $expectedKeys,
                'sql_has_results' => $sqlHasResults,
                'property_references' => $actualReferences,
                'recall_at_k' => $hasRelevant ? $hits / count($expectedKeys) : null,
                'precision_at_k' => $hasRelevant ? $hits / $k : null,
                'hit_rate_at_k' => $hasRelevant ? ($hits > 0 ? 1.0 : 0.0) : null,
                'mrr' => $hasRelevant && $firstRank !== null ? 1 / $firstRank : ($hasRelevant ? 0.0 : null),
                'ndcg_at_k' => $hasRelevant ? ($idcg === 0.0 ? 0.0 : $dcg / $idcg) : null,
                'sql_exact' => $sqlExact,
                'abstained' => $abstained,
                'answerable' => $answerable,
                'correct_abstention' => $correctAbstention,
            ];
        }

        if (array_diff_key($outcomes, $seen) !== []) {
            throw new InvalidArgumentException('Outcomes must match the dataset exactly.');
        }

        return [
            'case_count' => count($records),
            'retrieval_case_count' => $retrievalCount,
            'sql_case_count' => $sqlCount,
            'unanswerable_case_count' => $negativeCount,
            'answerable_case_count' => count($records) - $negativeCount,
            'metrics' => [
                'recall_at_k' => $retrievalCount ? $recall / $retrievalCount : 0.0,
                'precision_at_k' => $retrievalCount ? $precision / $retrievalCount : 0.0,
                'hit_rate_at_k' => $retrievalCount ? $hitRate / $retrievalCount : 0.0,
                'mrr' => $retrievalCount ? $mrr / $retrievalCount : 0.0,
                'ndcg_at_k' => $retrievalCount ? $ndcg / $retrievalCount : 0.0,
                'exact_sql_property_reference_accuracy' => $sqlCount ? $sqlCorrect / $sqlCount : 0.0,
                'correct_abstention_rate' => $negativeCount ? $correctAbstentions / $negativeCount : 0.0,
                'false_abstention_rate' => (count($records) - $negativeCount)
                    ? $falseAbstentions / (count($records) - $negativeCount) : 0.0,
            ],
            'cases' => $cases,
        ];
    }

    /** @return list<string> */
    private function validateUniqueList(mixed $values, string $label, bool $allowEmpty): array
    {
        if (! is_array($values) || ! array_is_list($values) || (! $allowEmpty && $values === [])) {
            throw new InvalidArgumentException("{$label} must be a list.");
        }
        $seen = [];
        foreach ($values as $value) {
            if (! is_string($value) || trim($value) === '' || isset($seen[$value])) {
                throw new InvalidArgumentException("{$label} must contain unique nonempty strings.");
            }
            $seen[$value] = true;
        }

        return $values;
    }

    private function validateDocumentKey(string $key, string $label): void
    {
        if (! preg_match('/\A(project|phase|property):[1-9][0-9]*\z/', $key)) {
            throw new InvalidArgumentException("{$label} is malformed.");
        }
    }

    /** @param list<string> $values
     * @return list<string>
     */
    private function normalizedSet(array $values): array
    {
        sort($values, SORT_STRING);

        return $values;
    }
}
