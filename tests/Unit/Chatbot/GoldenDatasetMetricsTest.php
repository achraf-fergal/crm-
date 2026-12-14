<?php

namespace Tests\Unit\Chatbot;

use App\Services\Chatbot\RagEvaluation\GoldenDatasetMetrics;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class GoldenDatasetMetricsTest extends TestCase
{
    public function test_computes_ranking_sql_and_abstention_metrics_with_fixed_k_denominator(): void
    {
        $records = [
            $this->record('semantic-1', ['property:1', 'property:2']),
            $this->record('sql-1', ['property:1'], ['reference' => 'GD-1'], ['GD-1', 'GD-2'], 'property_lookup'),
            $this->record('negative-1', [], null, [], 'unknown', false),
            $this->record('semantic-2', ['project:1']),
        ];

        $result = (new GoldenDatasetMetrics)->evaluate($records, [
            'semantic-1' => $this->outcome(['project:9', 'property:1']),
            'sql-1' => $this->outcome([], ['GD-2', 'GD-1'], true),
            'negative-1' => $this->outcome([], [], false),
            'semantic-2' => $this->outcome([]),
        ], 3);

        self::assertEqualsWithDelta(0.25, $result['metrics']['recall_at_k'], 1.0e-9);
        self::assertEqualsWithDelta(1 / 6, $result['metrics']['precision_at_k'], 1.0e-9);
        self::assertEqualsWithDelta(0.5, $result['metrics']['hit_rate_at_k'], 1.0e-9);
        self::assertEqualsWithDelta(0.25, $result['metrics']['mrr'], 1.0e-9);
        self::assertEqualsWithDelta((1 / log(3, 2)) / (1 + 1 / log(3, 2)) / 2, $result['metrics']['ndcg_at_k'], 1.0e-9);
        self::assertSame(1.0, $result['metrics']['exact_sql_property_reference_accuracy']);
        self::assertEqualsWithDelta(1.0, $result['metrics']['correct_abstention_rate'], 1.0e-9);
        self::assertEqualsWithDelta(1 / 3, $result['metrics']['false_abstention_rate'], 1.0e-9);
        self::assertNull($result['cases']['sql-1']['recall_at_k']);
        self::assertLessThanOrEqual(1.0, $result['metrics']['recall_at_k']);
        self::assertLessThanOrEqual(1.0, $result['metrics']['precision_at_k']);
    }

    public function test_sql_result_presence_drives_project_and_phase_abstention_not_property_references(): void
    {
        $records = [
            $this->record('project-hit', [], ['exact_reference' => 'PRJ-1'], [], 'project_lookup'),
            $this->record('project-empty', [], ['exact_reference' => 'PRJ-X'], [], 'project_lookup', false),
            $this->record('phase-hit', [], ['project_reference' => 'PRJ-1'], [], 'phase_search'),
            $this->record('phase-empty', [], ['project_reference' => 'PRJ-X'], [], 'phase_search', false),
        ];
        $result = (new GoldenDatasetMetrics)->evaluate($records, [
            'project-hit' => $this->outcome([], [], true),
            'project-empty' => $this->outcome([], [], false),
            'phase-hit' => $this->outcome([], [], true),
            'phase-empty' => $this->outcome([], [], false),
        ], 5);

        self::assertTrue($result['cases']['project-hit']['sql_has_results']);
        self::assertFalse($result['cases']['project-hit']['abstained']);
        self::assertFalse($result['cases']['project-empty']['sql_has_results']);
        self::assertTrue($result['cases']['project-empty']['correct_abstention']);
        self::assertTrue($result['cases']['phase-hit']['sql_has_results']);
        self::assertFalse($result['cases']['phase-hit']['abstained']);
        self::assertFalse($result['cases']['phase-empty']['sql_has_results']);
        self::assertTrue($result['cases']['phase-empty']['correct_abstention']);
    }

    public function test_rejects_duplicate_expected_and_actual_document_ids_and_duplicate_references(): void
    {
        $valid = $this->record('q1', ['property:1']);
        $outcome = ['q1' => $this->outcome(['property:1'])];
        $metrics = new GoldenDatasetMetrics;

        try {
            $metrics->evaluate([$this->record('q1', ['property:1', 'property:1'])], $outcome, 5);
            self::fail('Duplicate expected document IDs must fail.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('unique nonempty strings', $exception->getMessage());
        }

        try {
            $metrics->evaluate([$valid], ['q1' => $this->outcome(['property:1', 'property:1'])], 5);
            self::fail('Duplicate actual document IDs must fail.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('unique nonempty strings', $exception->getMessage());
        }

        try {
            $metrics->evaluate([$valid], ['q1' => $this->outcome(['property:unknown'])], 5);
            self::fail('Malformed actual document IDs must fail.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('malformed', $exception->getMessage());
        }

        try {
            $metrics->evaluate([$this->record('q1', [], ['reference' => 'X'], ['X', 'X'], 'property_lookup')], [
                'q1' => $this->outcome([], ['X']),
            ], 5);
            self::fail('Duplicate expected property references must fail.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('unique nonempty strings', $exception->getMessage());
        }

        try {
            $metrics->evaluate([$this->record('q1', [], ['reference' => 'X'], ['X'], 'property_lookup')], [
                'q1' => $this->outcome([], ['X', 'X'], true),
            ], 5);
            self::fail('Duplicate actual property references must fail.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('unique nonempty strings', $exception->getMessage());
        }
    }

    public function test_rejects_invalid_list_shapes_and_missing_or_extra_outcomes(): void
    {
        $record = $this->record('q1', []);
        $metrics = new GoldenDatasetMetrics;

        foreach ([
            [],
            ['q1' => ['document_keys' => [], 'property_references' => []]],
            ['other' => $this->outcome([])],
            ['q1' => ['document_keys' => ['property:1' => 'property:1'], 'property_references' => [], 'sql_has_results' => false]],
        ] as $invalidOutcomes) {
            try {
                $metrics->evaluate([$record], $invalidOutcomes, 5);
                self::fail('Malformed or mismatched outcomes must fail.');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }

        try {
            $invalidRecord = $record;
            $invalidRecord['expected_relevant_crm_document_keys'] = ['first' => 'property:1'];
            $metrics->evaluate([$invalidRecord], ['q1' => $this->outcome([])], 5);
            self::fail('Expected document keys must be a list.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('must be a list', $exception->getMessage());
        }
    }

    private function record(
        string $id,
        array $relevant = [],
        ?array $criteria = null,
        array $references = [],
        string $intent = 'semantic_project_question',
        bool $answerable = true,
    ): array {
        return [
            'question_id' => $id,
            'expected_intent' => $intent,
            'expected_sql_criteria' => $criteria,
            'expected_relevant_crm_document_keys' => $relevant,
            'expected_property_references' => $references,
            'answerable' => $answerable,
        ];
    }

    private function outcome(array $documentKeys, array $references = [], bool $sqlHasResults = false): array
    {
        return [
            'document_keys' => $documentKeys,
            'property_references' => $references,
            'sql_has_results' => $sqlHasResults,
        ];
    }
}
