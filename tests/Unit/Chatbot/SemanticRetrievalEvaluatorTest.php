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
        $this->assertEqualsWithDelta(1.0, $evaluator->cosineSimilarity([1.0e308], [1.0e-308]), 0.000001);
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
            'documents' => [
                ['document_id' => 'a'], ['document_id' => 'b'], ['document_id' => 'c'], ['document_id' => 'x'],
            ],
            'questions' => [
                ['id' => 'multi', 'retrieval_mode' => 'semantic', 'relevant_document_ids' => ['a', 'b'], 'is_negative' => false],
                ['id' => 'empty-positive', 'retrieval_mode' => 'semantic', 'relevant_document_ids' => ['c'], 'is_negative' => false],
                ['id' => 'negative', 'retrieval_mode' => 'abstain', 'relevant_document_ids' => [], 'is_negative' => true],
                ['id' => 'sql', 'retrieval_mode' => 'sql', 'relevant_document_ids' => [], 'is_negative' => false],
            ],
        ];
        $rankings = [
            'multi' => [
                ['document_id' => 'a', 'cosine_similarity' => 0.9],
                ['document_id' => 'x', 'cosine_similarity' => 0.8],
                ['document_id' => 'b', 'cosine_similarity' => 0.7],
            ],
            'empty-positive' => [],
            'negative' => [],
        ];

        $report = (new SemanticRetrievalEvaluator)->evaluate($dataset, $rankings, [
            'model' => 'simulated-test-model',
            'dimension' => 3,
            'input_format' => 'UTF-8 query and document content, verbatim',
        ]);

        $this->assertSame(4, $report['question_count']);
        $this->assertSame(3, $report['retrieval_question_count']);
        $this->assertSame(1, $report['sql_routed_question_count']);
        $this->assertSame(['sql'], $report['sql_routed_question_ids']);
        $this->assertSame(2, $report['positive_question_count']);
        $this->assertSame(1, $report['negative_question_count']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $report['dataset_sha256']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $report['corpus_sha256']);
        $this->assertNull($report['vector_input_sha256']);
        $this->assertEqualsWithDelta(0.5, $report['metrics']['top1_accuracy'], 0.000001);
        $this->assertEqualsWithDelta(0.5, $report['metrics']['hit_rate_at_1'], 0.000001);
        $this->assertEqualsWithDelta(0.5, $report['metrics']['hit_rate_at_3'], 0.000001);
        $this->assertEqualsWithDelta(0.5, $report['metrics']['recall_at_3'], 0.000001);
        $this->assertEqualsWithDelta(0.5, $report['metrics']['recall_at_5'], 0.000001);
        $this->assertEqualsWithDelta(0.2, $report['metrics']['precision_at_5'], 0.000001);
        $this->assertEqualsWithDelta(0.5, $report['metrics']['mrr_at_5'], 0.000001);
        $this->assertGreaterThan(0.0, $report['metrics']['ndcg_at_5']);
        $this->assertEqualsWithDelta(1.0, $report['metrics']['negative_empty_result_accuracy'], 0.000001);
        $this->assertSame(['status' => 'unknown', 'amount' => null, 'currency' => null], $report['actual_cost']);
    }

    public function test_abstention_queries_do_not_change_positive_query_precision_at_5(): void
    {
        $evaluator = new SemanticRetrievalEvaluator;
        $dataset = [
            'documents' => [['document_id' => 'relevant'], ['document_id' => 'other']],
            'questions' => [[
                'id' => 'semantic',
                'retrieval_mode' => 'semantic',
                'relevant_document_ids' => ['relevant'],
                'is_negative' => false,
            ]],
        ];
        $embedding = ['model' => 'test', 'dimension' => 2, 'input_format' => 'test'];
        $ranking = ['semantic' => [['document_id' => 'other', 'cosine_similarity' => 0.9]]];
        $positiveOnly = $evaluator->evaluate($dataset, $ranking, $embedding);
        $dataset['questions'][] = [
            'id' => 'abstention',
            'retrieval_mode' => 'abstain',
            'relevant_document_ids' => [],
            'is_negative' => true,
        ];
        $ranking['abstention'] = [];
        $withAbstention = $evaluator->evaluate($dataset, $ranking, $embedding);

        $this->assertSame($positiveOnly['metrics']['precision_at_5'], $withAbstention['metrics']['precision_at_5']);
        $this->assertEqualsWithDelta(1.0, $withAbstention['metrics']['negative_empty_result_accuracy'], 0.000001);
    }

    public function test_unknown_raw_candidate_is_false_positive_without_changing_current_corpus_hash(): void
    {
        $evaluator = new SemanticRetrievalEvaluator;
        $dataset = [
            'documents' => [['document_id' => 'current-property']],
            'questions' => [[
                'id' => 'q',
                'retrieval_mode' => 'semantic',
                'relevant_document_ids' => ['current-property'],
                'is_negative' => false,
            ]],
        ];
        $embedding = ['model' => 'test', 'dimension' => 2, 'input_format' => 'test'];
        $raw = $evaluator->evaluate($dataset, ['q' => [
            ['document_id' => 'stale-property', 'cosine_similarity' => 0.95],
            ['document_id' => 'current-property', 'cosine_similarity' => 0.9],
        ]], $embedding, allowUnknownRetrievedDocuments: true);
        $empty = $evaluator->evaluate($dataset, ['q' => []], $embedding);

        $this->assertEqualsWithDelta(0.0, $raw['metrics']['hit_rate_at_1'], 0.000001);
        $this->assertSame(1.0, $raw['metrics']['recall_at_5']);
        $this->assertEqualsWithDelta(0.2, $raw['metrics']['precision_at_5'], 0.000001);
        $this->assertSame($empty['corpus_sha256'], $raw['corpus_sha256']);
    }

    public function test_missing_current_relevance_label_and_unknown_eligible_ranking_remain_invalid(): void
    {
        $evaluator = new SemanticRetrievalEvaluator;
        $embedding = ['model' => 'test', 'dimension' => 2, 'input_format' => 'test'];
        $dataset = [
            'documents' => [['document_id' => 'current-property']],
            'questions' => [[
                'id' => 'q',
                'retrieval_mode' => 'semantic',
                'relevant_document_ids' => ['missing-property'],
                'is_negative' => false,
            ]],
        ];
        try {
            $evaluator->evaluate($dataset, ['q' => []], $embedding, allowUnknownRetrievedDocuments: true);
            $this->fail('A relevant label outside the current corpus must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('invalid relevant document ID', $exception->getMessage());
        }

        $dataset['questions'][0]['relevant_document_ids'] = ['current-property'];
        $this->expectException(InvalidArgumentException::class);
        $evaluator->evaluate($dataset, ['q' => [['document_id' => 'stale-property', 'cosine_similarity' => 0.9]]], $embedding);
    }

    public function test_ndcg_and_hit_metrics_cover_perfect_reversed_empty_and_partial_rankings(): void
    {
        $evaluator = new SemanticRetrievalEvaluator;
        $dataset = [
            'documents' => array_map(static fn (string $id): array => ['document_id' => $id], ['a', 'b', 'x', 'y', 'z']),
            'questions' => [[
                'id' => 'q',
                'retrieval_mode' => 'semantic',
                'relevant_document_ids' => ['a', 'b'],
                'is_negative' => false,
            ]],
        ];
        $embedding = ['model' => 'test', 'dimension' => 2, 'input_format' => 'test'];
        $ranking = static fn (array $ids): array => array_map(
            static fn (string $id, int $index): array => ['document_id' => $id, 'cosine_similarity' => 1 - ($index / 10)],
            $ids,
            array_keys($ids),
        );

        $perfect = $evaluator->evaluate($dataset, ['q' => $ranking(['a', 'b'])], $embedding);
        $reversed = $evaluator->evaluate($dataset, ['q' => $ranking(['x', 'y', 'z', 'b', 'a'])], $embedding);
        $empty = $evaluator->evaluate($dataset, ['q' => []], $embedding);
        $partial = $evaluator->evaluate($dataset, ['q' => $ranking(['a'])], $embedding);

        $this->assertSame(1.0, $perfect['metrics']['ndcg_at_5']);
        $this->assertEqualsWithDelta(1.0, $perfect['metrics']['hit_rate_at_1'], 0.000001);
        $this->assertEqualsWithDelta(0.0, $reversed['metrics']['hit_rate_at_3'], 0.000001);
        $this->assertLessThan(1.0, $reversed['metrics']['ndcg_at_5']);
        $this->assertEqualsWithDelta(0.0, $empty['metrics']['ndcg_at_5'], 0.000001);
        $this->assertEqualsWithDelta(0.5, $partial['metrics']['recall_at_5'], 0.000001);
        $this->assertEqualsWithDelta(0.2, $partial['metrics']['precision_at_5'], 0.000001);
    }

    public function test_treats_explicit_empty_results_separately_from_missing_rankings(): void
    {
        $report = (new SemanticRetrievalEvaluator)->evaluate([
            'documents' => [['document_id' => 'doc:1']],
            'questions' => [
                ['id' => 'negative', 'retrieval_mode' => 'abstain', 'relevant_document_ids' => [], 'is_negative' => true],
            ],
        ], ['negative' => []], [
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

    public function test_requires_explicit_empty_results_and_rejects_invalid_scores_or_unknown_documents(): void
    {
        $evaluator = new SemanticRetrievalEvaluator;
        $dataset = [
            'documents' => [['document_id' => 'doc:1']],
            'questions' => [['id' => 'q1', 'retrieval_mode' => 'semantic', 'relevant_document_ids' => ['doc:1'], 'is_negative' => false]],
        ];
        $embedding = ['model' => 'test', 'dimension' => 1, 'input_format' => 'verbatim'];

        foreach ([
            [],
            ['q1' => [['document_id' => 'unknown:1', 'cosine_similarity' => 0.5]]],
            ['q1' => [['document_id' => 'doc:1', 'cosine_similarity' => 1.01]]],
            ['q1' => [['document_id' => 'doc:1', 'cosine_similarity' => NAN]]],
            ['q1' => [['document_id' => 'doc:1', 'cosine_similarity' => '0.5']]],
            ['q1' => [['document_id' => 'doc:1', 'cosine_similarity' => 0.5], ['document_id' => 'doc:1', 'cosine_similarity' => 0.5]]],
        ] as $rankings) {
            try {
                $evaluator->evaluate($dataset, $rankings, $embedding);
                $this->fail('Expected incomplete or invalid rankings to throw.');
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_rejects_invalid_duplicate_and_non_vector_relevance_labels(): void
    {
        $evaluator = new SemanticRetrievalEvaluator;
        $embedding = ['model' => 'test', 'dimension' => 1, 'input_format' => 'verbatim'];
        $cases = [
            ['semantic', ['unknown:1'], false],
            ['semantic', ['doc:1', 'doc:1'], false],
            ['abstain', ['doc:1'], true],
            ['sql', ['doc:1'], false],
        ];

        foreach ($cases as [$mode, $relevantIds, $isNegative]) {
            $dataset = [
                'documents' => [['document_id' => 'doc:1']],
                'questions' => [[
                    'id' => 'q1',
                    'retrieval_mode' => $mode,
                    'relevant_document_ids' => $relevantIds,
                    'is_negative' => $isNegative,
                ]],
            ];
            $rankings = $mode === 'sql' ? [] : ['q1' => []];

            try {
                $evaluator->evaluate($dataset, $rankings, $embedding);
                $this->fail('Expected invalid relevance labels to be rejected.');
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_rejects_inconsistent_negative_question_labels(): void
    {
        $evaluator = new SemanticRetrievalEvaluator;
        $embedding = ['model' => 'test', 'dimension' => 1, 'input_format' => 'verbatim'];

        $this->expectException(InvalidArgumentException::class);
        $evaluator->evaluate([
            'documents' => [['document_id' => 'doc:1']],
            'questions' => [['id' => 'bad', 'retrieval_mode' => 'semantic', 'relevant_document_ids' => ['doc:1'], 'is_negative' => true]],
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
        $retrievalModes = array_unique(array_column($dataset['questions'], 'retrieval_mode'));
        $this->assertContains('semantic', $retrievalModes);
        $this->assertContains('sql', $retrievalModes);
        $this->assertContains('abstain', $retrievalModes);

        foreach ($dataset['questions'] as $question) {
            if (str_contains($question['id'], 'unknown-price')) {
                $this->assertSame('sql', $question['retrieval_mode']);
                $this->assertSame('SQLite', $question['expected_answer_facts']['source_of_truth']);
            }
        }

        foreach ($dataset['questions'] as $question) {
            $this->assertArrayHasKey('expected_answer_facts', $question);
            foreach ($question['relevant_document_ids'] as $documentId) {
                $this->assertContains($documentId, $documentIds);
            }
            if ($question['retrieval_mode'] === 'semantic') {
                $this->assertFalse($question['is_negative']);
                $this->assertNotEmpty($question['relevant_document_ids']);
            } elseif ($question['retrieval_mode'] === 'abstain') {
                $this->assertTrue($question['is_negative']);
                $this->assertSame([], $question['relevant_document_ids']);
            } else {
                $this->assertSame('sql', $question['retrieval_mode']);
                $this->assertFalse($question['is_negative']);
                $this->assertSame([], $question['relevant_document_ids']);
            }
        }
    }
}
