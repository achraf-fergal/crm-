<?php

namespace App\Services\Chatbot\RagEvaluation;

use InvalidArgumentException;

/** Deterministic retrieval and SQL reference-set metrics for Golden records. */
class GoldenDatasetMetrics
{
    /**
     * @param  list<array<string, mixed>>  $records
     * @param  array<string, array{document_keys: list<string>, property_references: list<string>, project_references: list<string>, phase_references: list<string>, sql_has_results: bool}>  $outcomes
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

        $retrievalCount = $sqlCount = 0;
        $recall = $precision = $hitRate = $mrr = $ndcg = 0.0;
        $sqlCounts = ['property' => 0, 'project' => 0, 'phase' => 0];
        $sqlCorrect = ['property' => 0, 'project' => 0, 'phase' => 0];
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
            $expectedKeys = $this->validateUniqueList($record['expected_relevant_crm_document_keys'] ?? null, "Expected document keys for {$id}");
            foreach ($expectedKeys as $key) {
                $this->validateDocumentKey($key, "Expected document key for {$id}");
            }
            $expectedReferences = [
                'property' => $this->validateUniqueList($record['expected_property_references'] ?? null, "Expected property references for {$id}"),
                'project' => $this->validateUniqueList($record['expected_project_references'] ?? null, "Expected project references for {$id}"),
                'phase' => $this->validateUniqueList($record['expected_phase_references'] ?? null, "Expected phase references for {$id}"),
            ];

            $actual = $outcomes[$id];
            if (! is_array($actual) || array_is_list($actual)) {
                throw new InvalidArgumentException("Outcome for {$id} must be an object.");
            }
            $rankedAll = $this->validateUniqueList($actual['document_keys'] ?? null, "Actual document keys for {$id}");
            foreach ($rankedAll as $key) {
                $this->validateDocumentKey($key, "Actual document key for {$id}");
            }
            $actualReferences = [
                'property' => $this->validateUniqueList($actual['property_references'] ?? null, "Actual property references for {$id}"),
                'project' => $this->validateUniqueList($actual['project_references'] ?? null, "Actual project references for {$id}"),
                'phase' => $this->validateUniqueList($actual['phase_references'] ?? null, "Actual phase references for {$id}"),
            ];
            $criteria = $record['expected_sql_criteria'] ?? null;
            if ($criteria !== null && (! is_array($criteria) || ($criteria !== [] && array_is_list($criteria)))) {
                throw new InvalidArgumentException("SQL criteria for {$id} must be an object or null.");
            }
            $isSql = is_array($criteria) && $criteria !== [];
            $sqlHasResults = $actual['sql_has_results'] ?? null;
            if (! is_bool($sqlHasResults)) {
                throw new InvalidArgumentException("SQL result presence for {$id} must be a boolean.");
            }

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
                $ndcg += $idcg === 0.0 ? 0.0 : min(1.0, $dcg / $idcg);
            }

            $entity = match ($record['expected_intent'] ?? null) {
                'property_lookup', 'property_search' => 'property',
                'project_lookup', 'project_search' => 'project',
                'phase_lookup', 'phase_search' => 'phase',
                default => null,
            };
            $sqlExact = null;
            if ($isSql && $entity === null) {
                throw new InvalidArgumentException("SQL question {$id} must declare a property, project, or phase intent.");
            }
            if ($isSql && $entity !== null) {
                if ($sqlHasResults !== ($actualReferences[$entity] !== [])) {
                    throw new InvalidArgumentException("SQL result presence and {$entity} references are inconsistent for {$id}.");
                }
                $sqlCount++;
                $sqlCounts[$entity]++;
                $sqlExact = $this->normalizedSet($expectedReferences[$entity]) === $this->normalizedSet($actualReferences[$entity]);
                $sqlCorrect[$entity] += $sqlExact ? 1 : 0;
            }

            $retrievalEmpty = $rankedAll === [];
            $eligibleCandidateAvailable = ! $retrievalEmpty;
            $cases[$id] = [
                'retrieved_document_keys' => $ranked,
                'expected_relevant_document_keys' => $expectedKeys,
                'sql_has_results' => $sqlHasResults,
                'property_references' => $actualReferences['property'],
                'project_references' => $actualReferences['project'],
                'phase_references' => $actualReferences['phase'],
                'expected_property_references' => $expectedReferences['property'],
                'expected_project_references' => $expectedReferences['project'],
                'expected_phase_references' => $expectedReferences['phase'],
                'eligible_candidate_available' => $eligibleCandidateAvailable,
                'retrieval_empty' => $retrievalEmpty,
                'recall_at_k' => $hasRelevant ? $hits / count($expectedKeys) : null,
                'precision_at_k' => $hasRelevant ? $hits / $k : null,
                'hit_rate_at_k' => $hasRelevant ? ($hits > 0 ? 1.0 : 0.0) : null,
                'mrr' => $hasRelevant && $firstRank !== null ? 1 / $firstRank : ($hasRelevant ? 0.0 : null),
                'ndcg_at_k' => $hasRelevant ? ($idcg === 0.0 ? 0.0 : min(1.0, $dcg / $idcg)) : null,
                'sql_exact' => $sqlExact,
            ];
        }

        if (array_diff_key($outcomes, $seen) !== []) {
            throw new InvalidArgumentException('Outcomes must match the dataset exactly.');
        }

        return [
            'case_count' => count($records),
            'retrieval_case_count' => $retrievalCount,
            'sql_case_count' => $sqlCount,
            'metrics' => [
                'recall_at_k' => $retrievalCount ? min(1.0, $recall / $retrievalCount) : 0.0,
                'precision_at_k' => $retrievalCount ? min(1.0, $precision / $retrievalCount) : 0.0,
                'hit_rate_at_k' => $retrievalCount ? min(1.0, $hitRate / $retrievalCount) : 0.0,
                'mrr' => $retrievalCount ? min(1.0, $mrr / $retrievalCount) : 0.0,
                'ndcg_at_k' => $retrievalCount ? min(1.0, $ndcg / $retrievalCount) : 0.0,
                'exact_sql_property_reference_accuracy' => $sqlCounts['property'] ? $sqlCorrect['property'] / $sqlCounts['property'] : 0.0,
                'exact_sql_project_reference_accuracy' => $sqlCounts['project'] ? $sqlCorrect['project'] / $sqlCounts['project'] : 0.0,
                'exact_sql_phase_reference_accuracy' => $sqlCounts['phase'] ? $sqlCorrect['phase'] / $sqlCounts['phase'] : 0.0,
            ],
            'cases' => $cases,
        ];
    }

    /** @return list<string> */
    private function validateUniqueList(mixed $values, string $label): array
    {
        if (! is_array($values) || ! array_is_list($values)) {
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
