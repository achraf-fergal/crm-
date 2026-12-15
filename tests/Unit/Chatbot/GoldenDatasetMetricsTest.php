<?php

namespace Tests\Unit\Chatbot;

use App\Services\Chatbot\RagEvaluation\GoldenDatasetMetrics;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class GoldenDatasetMetricsTest extends TestCase
{
    public function test_evaluates_bounded_ranking_and_exact_entity_reference_sets(): void
    {
        $records = [
            $this->record('semantic-1', ['property:1', 'property:2']),
            $this->record('property-1', [], ['reference' => 'GD-1'], ['GD-1', 'GD-2'], 'property_lookup'),
            $this->record('project-1', [], ['exact_reference' => 'PRJ-1'], [], 'project_lookup', ['PRJ-1']),
            $this->record('phase-1', [], ['exact_reference' => 'PHA-1'], [], 'phase_lookup', [], ['PHA-1']),
        ];

        $result = (new GoldenDatasetMetrics)->evaluate($records, [
            'semantic-1' => $this->outcome(['project:9', 'property:1']),
            'property-1' => $this->outcome([], ['GD-2', 'GD-1'], sqlHasResults: true),
            'project-1' => $this->outcome([], projectReferences: ['PRJ-1'], sqlHasResults: true),
            'phase-1' => $this->outcome([], phaseReferences: ['PHA-1'], sqlHasResults: true),
        ], 3);

        self::assertSame(0.5, $result['metrics']['recall_at_k']);
        self::assertEqualsWithDelta(1 / 3, $result['metrics']['precision_at_k'], 1.0e-9);
        self::assertLessThanOrEqual(1.0, $result['metrics']['ndcg_at_k']);
        self::assertEqualsWithDelta(1.0, $result['metrics']['exact_sql_property_reference_accuracy'], 1.0e-9);
        self::assertEqualsWithDelta(1.0, $result['metrics']['exact_sql_project_reference_accuracy'], 1.0e-9);
        self::assertEqualsWithDelta(1.0, $result['metrics']['exact_sql_phase_reference_accuracy'], 1.0e-9);
        self::assertTrue($result['cases']['project-1']['sql_has_results']);
        self::assertSame(['PRJ-1'], $result['cases']['project-1']['project_references']);
        self::assertSame(['PHA-1'], $result['cases']['phase-1']['phase_references']);
        self::assertFalse($result['cases']['semantic-1']['retrieval_empty']);
    }

    public function test_candidate_eligibility_is_not_proof_of_requested_fact_or_answer_faithfulness(): void
    {
        $records = [
            $this->record('sql-hit', [], ['reference' => 'GD-1'], ['GD-1'], 'property_lookup'),
            $this->record('semantic-hit', ['property:1'], null, [], 'semantic_property_question'),
            $this->record('empty', [], null),
        ];
        $result = (new GoldenDatasetMetrics)->evaluate($records, [
            'sql-hit' => $this->outcome([], ['GD-1'], sqlHasResults: true),
            'semantic-hit' => $this->outcome(['property:1']),
            'empty' => $this->outcome([]),
        ], 5);

        self::assertTrue($result['cases']['sql-hit']['sql_has_results']);
        self::assertFalse($result['cases']['sql-hit']['eligible_candidate_available']);
        self::assertTrue($result['cases']['sql-hit']['retrieval_empty']);
        self::assertTrue($result['cases']['semantic-hit']['eligible_candidate_available']);
        self::assertFalse($result['cases']['empty']['eligible_candidate_available']);
        self::assertTrue($result['cases']['empty']['retrieval_empty']);
        self::assertArrayNotHasKey('correct_abstention_rate', $result['metrics']);
        self::assertArrayNotHasKey('false_abstention_rate', $result['metrics']);
        self::assertArrayNotHasKey('abstained', $result['cases']['empty']);
    }

    public function test_sql_result_presence_must_match_selected_entity_references(): void
    {
        $metrics = new GoldenDatasetMetrics;
        $cases = [
            [$this->record('property-empty-refs', [], ['reference' => 'P-1'], [], 'property_lookup'), $this->outcome([], sqlHasResults: true)],
            [$this->record('project-has-refs', [], ['exact_reference' => 'PR-1'], [], 'project_lookup'), $this->outcome([], projectReferences: ['PR-1'], sqlHasResults: false)],
            [$this->record('phase-empty-refs', [], ['exact_reference' => 'PH-1'], [], 'phase_lookup'), $this->outcome([], sqlHasResults: true)],
        ];

        foreach ($cases as [$record, $outcome]) {
            try {
                $metrics->evaluate([$record], [$record['question_id'] => $outcome], 5);
                self::fail('SQL result presence must agree with selected entity references.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString($record['question_id'], $exception->getMessage());
            }
        }
    }

    public function test_rejects_duplicate_or_malformed_ids_and_non_list_arrays(): void
    {
        $metrics = new GoldenDatasetMetrics;
        $valid = $this->record('q1', ['property:1']);

        foreach ([
            [$this->record('q1', ['property:1', 'property:1']), ['q1' => $this->outcome([])]],
            [$valid, ['q1' => $this->outcome(['property:1', 'property:1'])]],
            [$this->record('q1', ['']), ['q1' => $this->outcome([])]],
            [$this->record('q1', [42]), ['q1' => $this->outcome([])]],
            [$valid, ['q1' => $this->outcome([''])]],
            [$valid, ['q1' => $this->outcome([42])]],
            [$this->record('q1', ['property:1' => 'property:1']), ['q1' => $this->outcome([])]],
            [$valid, ['q1' => ['document_keys' => ['first' => 'property:1'], 'property_references' => [], 'project_references' => [], 'phase_references' => [], 'sql_has_results' => false]]],
        ] as [$record, $outcome]) {
            try {
                $metrics->evaluate([$record], $outcome, 5);
                self::fail('Malformed identifiers and lists must be rejected.');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
    }

    public function test_rejects_duplicate_or_invalid_entity_references(): void
    {
        $metrics = new GoldenDatasetMetrics;
        $valid = $this->record('q1', [], ['reference' => 'GD-1'], ['GD-1'], 'property_lookup');
        foreach ([
            [$valid, $this->outcome([], ['GD-1', 'GD-1'], sqlHasResults: true)],
            [$this->record('q1', [], ['reference' => 'GD-1'], ['GD-1', 'GD-1'], 'property_lookup'), $this->outcome([])],
            [$this->record('q1', [], ['exact_reference' => 'PRJ-1'], [], 'project_lookup', [], ['PRJ-1', 'PRJ-1']), $this->outcome([], projectReferences: ['PRJ-1'], sqlHasResults: true)],
        ] as [$record, $outcome]) {
            try {
                $metrics->evaluate([$record], ['q1' => $outcome], 5);
                self::fail('Invalid reference lists must be rejected.');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
    }

    private function record(
        string $id,
        array $relevant = [],
        ?array $criteria = null,
        array $propertyReferences = [],
        string $intent = 'semantic_project_question',
        array $projectReferences = [],
        array $phaseReferences = [],
    ): array {
        return [
            'question_id' => $id,
            'expected_intent' => $intent,
            'expected_sql_criteria' => $criteria,
            'expected_relevant_crm_document_keys' => $relevant,
            'expected_property_references' => $propertyReferences,
            'expected_project_references' => $projectReferences,
            'expected_phase_references' => $phaseReferences,
        ];
    }

    private function outcome(
        array $documentKeys,
        array $propertyReferences = [],
        array $projectReferences = [],
        array $phaseReferences = [],
        bool $sqlHasResults = false,
    ): array {
        return [
            'document_keys' => $documentKeys,
            'property_references' => $propertyReferences,
            'project_references' => $projectReferences,
            'phase_references' => $phaseReferences,
            'sql_has_results' => $sqlHasResults,
        ];
    }
}
