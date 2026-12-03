<?php

namespace Tests\Unit\Chatbot;

use App\Services\Chatbot\RagEvaluation\SemanticRetrievalEvaluator;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Tests\TestCase;

class SemanticRetrievalEvaluatorTest extends TestCase
{
    public function test_calculates_cosine_similarity_and_ranks_with_stable_tie_breaking(): void
    {
        $evaluator = new SemanticRetrievalEvaluator;

        $this->assertEqualsWithDelta(0.0, $evaluator->cosineSimilarity([1, 0], [0, 1]), 0.000001);
        $this->assertEqualsWithDelta(1.0, $evaluator->cosineSimilarity([1, 1], [2, 2]), 0.000001);
        $this->assertSame([
            ['document_id' => 'a-doc', 'cosine_similarity' => 1.0],
            ['document_id' => 'z-doc', 'cosine_similarity' => 1.0],
            ['document_id' => 'orthogonal', 'cosine_similarity' => 0.0],
        ], $evaluator->rankDocuments([1, 0], [
            'z-doc' => [1, 0],
            'orthogonal' => [0, 1],
            'a-doc' => [1, 0],
        ]));
        $this->assertSame([], $evaluator->rankDocuments([1, 0], ['orthogonal' => [0, 1]], 0.1));
    }

    public function test_rejects_invalid_and_incompatible_vectors(): void
    {
        $evaluator = new SemanticRetrievalEvaluator;

        foreach ([
            fn () => $evaluator->cosineSimilarity([], [1]),
            fn () => $evaluator->cosineSimilarity([0, 0], [1, 0]),
            fn () => $evaluator->cosineSimilarity([1, 0], [1]),
            fn () => $evaluator->cosineSimilarity([INF], [1]),
            fn () => $evaluator->cosineSimilarity(['1'], [1]),
            fn () => $evaluator->cosineSimilarity([1.0e308], [1.0e308]),
        ] as $invalidCall) {
            try {
                $invalidCall();
                $this->fail('Expected invalid vectors to throw.');
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_calculates_metrics_for_multiple_relevant_docs_empty_results_and_negatives(): void
    {
        $dataset = [
            'dataset_version' => 'test-v1',
            'corpus_version' => 'test-corpus-v1',
            'questions' => [
                ['id' => 'multi', 'relevant_document_ids' => ['a', 'b'], 'is_negative' => false],
                ['id' => 'empty-positive', 'relevant_document_ids' => ['c'], 'is_negative' => false],
                ['id' => 'negative', 'relevant_document_ids' => [], 'is_negative' => true],
            ],
        ];
        $rankings = [
            'multi' => ['a', 'x', 'b'],
            'negative' => [],
        ];

        $report = (new SemanticRetrievalEvaluator)->evaluate($dataset, $rankings, [
            'model' => 'simulated-test-model',
            'dimension' => 3,
            'input_format' => 'UTF-8 query and document content, verbatim',
        ]);

        $this->assertSame(3, $report['question_count']);
        $this->assertSame(2, $report['positive_question_count']);
        $this->assertSame(1, $report['negative_question_count']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $report['dataset_sha256']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $report['corpus_sha256']);
        $this->assertNull($report['vector_input_sha256']);
        $this->assertEqualsWithDelta(0.5, $report['metrics']['top1_accuracy'], 0.000001);
        $this->assertEqualsWithDelta(0.5, $report['metrics']['recall_at_3'], 0.000001);
        $this->assertEqualsWithDelta(0.5, $report['metrics']['recall_at_5'], 0.000001);
        $this->assertEqualsWithDelta(2 / 15, $report['metrics']['precision_at_5'], 0.000001);
        $this->assertEqualsWithDelta(0.5, $report['metrics']['mrr_at_5'], 0.000001);
        $this->assertEqualsWithDelta(1.0, $report['metrics']['negative_empty_result_accuracy'], 0.000001);
        $this->assertSame(['status' => 'unknown', 'amount' => null, 'currency' => null], $report['actual_cost']);
    }

    public function test_allows_incomplete_results_and_returns_zero_for_empty_positive_set(): void
    {
        $report = (new SemanticRetrievalEvaluator)->evaluate([
            'questions' => [
                ['id' => 'negative', 'relevant_document_ids' => [], 'is_negative' => true],
            ],
        ], [], [
            'model' => 'simulated',
            'dimension' => 2,
            'input_format' => 'UTF-8 verbatim',
        ]);

        $this->assertSame(0.0, $report['metrics']['top1_accuracy']);
        $this->assertSame(0.0, $report['metrics']['recall_at_3']);
        $this->assertSame(0.0, $report['metrics']['recall_at_5']);
        $this->assertSame(0.0, $report['metrics']['precision_at_5']);
        $this->assertSame(0.0, $report['metrics']['mrr_at_5']);
        $this->assertEqualsWithDelta(1.0, $report['metrics']['negative_empty_result_accuracy'], 0.000001);
    }

    public function test_rejects_inconsistent_negative_question_labels(): void
    {
        $evaluator = new SemanticRetrievalEvaluator;
        $embedding = ['model' => 'test', 'dimension' => 1, 'input_format' => 'verbatim'];

        $this->expectException(InvalidArgumentException::class);
        $evaluator->evaluate([
            'questions' => [['id' => 'bad', 'relevant_document_ids' => ['doc:1'], 'is_negative' => true]],
        ], [], $embedding);
    }

    public function test_versioned_dataset_covers_languages_search_types_and_has_valid_references(): void
    {
        $dataset = json_decode(File::get(base_path('docs/chatbot/rag-evaluation/dataset-v1.json')), true, flags: JSON_THROW_ON_ERROR);
        $documentIds = array_column($dataset['documents'], 'document_id');
        $languages = array_values(array_unique(array_column($dataset['questions'], 'language')));
        sort($languages);
        $searchTypes = array_unique(array_column($dataset['questions'], 'expected_search_type'));

        $this->assertSame('public-rag-golden-v1', $dataset['dataset_version']);
        $this->assertSame(['ar', 'en', 'fr'], $languages);
        $this->assertContains('project', $searchTypes);
        $this->assertContains('phase', $searchTypes);
        $this->assertContains('property', $searchTypes);
        $this->assertContains('mixed', $searchTypes);
        $this->assertContains(true, array_column($dataset['questions'], 'is_negative'));

        foreach ($dataset['questions'] as $question) {
            $this->assertArrayHasKey('expected_answer_facts', $question);
            foreach ($question['relevant_document_ids'] as $documentId) {
                $this->assertContains($documentId, $documentIds);
            }
            $this->assertSame($question['is_negative'], $question['relevant_document_ids'] === []);
        }
    }
}
