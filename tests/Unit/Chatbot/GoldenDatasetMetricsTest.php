<?php

namespace Tests\Unit\Chatbot;

use App\Services\Chatbot\RagEvaluation\GoldenDatasetMetrics;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class GoldenDatasetMetricsTest extends TestCase
{
    public function test_computes_binary_ranking_sql_and_abstention_metrics_with_fixed_k_denominator(): void
    {
        $records = [
            [
                'question_id' => 'semantic-1',
                'expected_sql_criteria' => null,
                'expected_relevant_crm_document_keys' => ['property:1', 'property:2'],
                'expected_property_references' => [],
                'answerable' => true,
            ],
            [
                'question_id' => 'sql-1',
                'expected_intent' => 'property_lookup',
                'expected_sql_criteria' => ['reference' => 'GD-1'],
                'expected_relevant_crm_document_keys' => ['property:1'],
                'expected_property_references' => ['GD-1', 'GD-2'],
                'answerable' => true,
            ],
            [
                'question_id' => 'negative-1',
                'expected_sql_criteria' => null,
                'expected_relevant_crm_document_keys' => [],
                'expected_property_references' => [],
                'answerable' => false,
            ],
            [
                'question_id' => 'semantic-2',
                'expected_sql_criteria' => null,
                'expected_relevant_crm_document_keys' => ['project:1'],
                'expected_property_references' => [],
                'answerable' => true,
            ],
        ];

        $result = app(GoldenDatasetMetrics::class)->evaluate($records, [
            'semantic-1' => ['document_keys' => ['project:9', 'property:1'], 'abstained' => false],
            'sql-1' => ['document_keys' => [], 'property_references' => ['GD-2', 'GD-1'], 'abstained' => false],
            'negative-1' => ['document_keys' => [], 'abstained' => true],
            'semantic-2' => ['document_keys' => [], 'abstained' => true],
        ], 3);

        $this->assertEqualsWithDelta(0.25, $result['metrics']['recall_at_k'], 1.0e-9);
        $this->assertEqualsWithDelta(1 / 6, $result['metrics']['precision_at_k'], 1.0e-9);
        $this->assertEqualsWithDelta(0.5, $result['metrics']['hit_rate_at_k'], 1.0e-9);
        $this->assertEqualsWithDelta(0.25, $result['metrics']['mrr'], 1.0e-9);
        $this->assertEqualsWithDelta((1 / log(3, 2)) / (1 + 1 / log(3, 2)) / 2, $result['metrics']['ndcg_at_k'], 1.0e-9);
        $this->assertEqualsWithDelta(1.0, $result['metrics']['exact_sql_property_reference_accuracy'], 1.0e-9);
        $this->assertEqualsWithDelta(1.0, $result['metrics']['correct_abstention_rate'], 1.0e-9);
        $this->assertEqualsWithDelta(1 / 3, $result['metrics']['false_abstention_rate'], 1.0e-9);
        $this->assertNull($result['cases']['sql-1']['recall_at_k']);
    }

    public function test_rejects_invalid_cutoff_and_missing_outcomes(): void
    {
        $records = [[
            'question_id' => 'q1',
            'expected_sql_criteria' => null,
            'expected_relevant_crm_document_keys' => [],
            'expected_property_references' => [],
            'answerable' => false,
        ]];

        try {
            app(GoldenDatasetMetrics::class)->evaluate($records, [], 0);
            $this->fail('Expected invalid K to be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('K must', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        app(GoldenDatasetMetrics::class)->evaluate($records, [], 1);
    }
}
