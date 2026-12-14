<?php

namespace App\Services\Chatbot\RagEvaluation;

use InvalidArgumentException;

/** Deterministic retrieval and SQL metrics for JSONL golden records. */
class GoldenDatasetMetrics
{
    /**
     * @param  list<array<string, mixed>>  $records
     * @param  array<string, array{document_keys?: list<string>, property_references?: list<string>, abstained?: bool}>  $outcomes
     * @return array<string, mixed>
     */
    public function evaluate(array $records, array $outcomes, int $k): array
    {
        if ($k < 1 || $k > 100) {
            throw new InvalidArgumentException('K must be between 1 and 100.');
        }

        $retrievalCount = $sqlCount = $negativeCount = $correctAbstentions = $falseAbstentions = 0;
        $recall = $precision = $hitRate = $mrr = $ndcg = $sqlCorrect = 0.0;
        $cases = [];
        $seen = [];

        foreach ($records as $record) {
            $id = $record['question_id'] ?? null;
            if (! is_string($id) || $id === '' || isset($seen[$id]) || ! isset($outcomes[$id])) {
                throw new InvalidArgumentException('Dataset question IDs must be unique and have exactly one outcome.');
            }
            $seen[$id] = true;
            $actual = $outcomes[$id];
            $expectedKeys = $record['expected_relevant_crm_document_keys'] ?? [];
            $ranked = array_slice($actual['document_keys'] ?? [], 0, $k);
            $relevant = array_fill_keys($expectedKeys, true);
            $hits = count(array_filter($ranked, static fn (string $key): bool => isset($relevant[$key])));
            $isSql = is_array($record['expected_sql_criteria'] ?? null) && $record['expected_sql_criteria'] !== [];
            $hasRelevant = ! $isSql && $expectedKeys !== [];
            $firstRank = null;
            foreach ($ranked as $index => $key) {
                if (isset($relevant[$key])) {
                    $firstRank = $index + 1;
                    break;
                }
            }

            if ($hasRelevant) {
                $retrievalCount++;
                $recall += $hits / count($expectedKeys);
                // Missing positions through K are non-relevant; denominator is always K.
                $precision += $hits / $k;
                $hitRate += $hits > 0 ? 1 : 0;
                $mrr += $firstRank === null ? 0 : 1 / $firstRank;
                $dcg = 0.0;
                foreach ($ranked as $index => $key) {
                    if (isset($relevant[$key])) {
                        $dcg += 1 / log($index + 2, 2);
                    }
                }
                $idealHits = min(count($expectedKeys), $k);
                $idcg = 0.0;
                for ($index = 0; $index < $idealHits; $index++) {
                    $idcg += 1 / log($index + 2, 2);
                }
                $ndcg += $idcg === 0.0 ? 0.0 : $dcg / $idcg;
            }

            $sqlExpected = $record['expected_property_references'] ?? [];
            $sqlCriteria = $record['expected_sql_criteria'] ?? null;
            $sqlExact = null;
            if (is_array($sqlCriteria) && $sqlCriteria !== []
                && in_array($record['expected_intent'] ?? null, ['property_lookup', 'property_search'], true)) {
                $sqlCount++;
                $expectedSet = $this->normalizedSet($sqlExpected);
                $actualSet = $this->normalizedSet($actual['property_references'] ?? []);
                $sqlExact = $expectedSet === $actualSet;
                $sqlCorrect += $sqlExact ? 1 : 0;
            }

            $answerable = (bool) ($record['answerable'] ?? true);
            $abstained = (bool) ($actual['abstained'] ?? false);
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

        if (count($seen) !== count($records) || array_diff_key($outcomes, $seen) !== []) {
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

    /** @param list<string> $values
     * @return list<string>
     */
    private function normalizedSet(array $values): array
    {
        $values = array_values(array_unique(array_map(static fn (string $value): string => trim($value), $values)));
        sort($values, SORT_STRING);

        return $values;
    }
}
