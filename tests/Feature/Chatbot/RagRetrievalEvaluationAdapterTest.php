<?php

namespace Tests\Feature\Chatbot;

use App\Services\Chatbot\PublicKnowledgeDocumentBuilder;
use App\Services\Chatbot\Rag\RagCandidateRevalidationService;
use App\Services\Chatbot\Rag\RagSemanticVectorSearchService;
use App\Services\Chatbot\RagEvaluation\RagRetrievalEvaluationAdapter;
use App\Services\Chatbot\RagEvaluation\SemanticRetrievalEvaluator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use LogicException;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class RagRetrievalEvaluationAdapterTest extends TestCase
{
    use RefreshDatabase;

    public function test_adapter_reports_raw_and_eligible_rankings_without_document_content(): void
    {
        $search = Mockery::mock(RagSemanticVectorSearchService::class);
        $search->shouldReceive('search')->once()->with('public apartment?', 5)->andReturn([[
            'document_key' => 'property:12',
            'document_type' => 'property',
            'source_type' => 'property',
            'source_id' => 12,
            'similarity' => 0.95,
            'content_hash' => str_repeat('a', 64),
        ], [
            'document_key' => 'property:13',
            'document_type' => 'property',
            'source_type' => 'property',
            'source_id' => 13,
            'similarity' => 0.9,
            'content_hash' => str_repeat('b', 64),
        ]]);
        $revalidation = Mockery::mock(RagCandidateRevalidationService::class);
        $revalidation->shouldReceive('evaluateCandidates')->once()->withArgs(fn (array $candidates): bool => $candidates[0]['raw_rank'] === 1 && $candidates[1]['raw_rank'] === 2)->andReturn([[
            'document_key' => 'property:12',
            'raw_rank' => 1,
            'eligible_rank' => null,
            'indexed_content_hash' => str_repeat('a', 64),
            'current_source_hash' => null,
            'similarity' => 0.95,
            'eligible' => false,
            'rejection_reason_code' => 'no_current_public_document',
        ], [
            'document_key' => 'property:13',
            'raw_rank' => 2,
            'eligible_rank' => 1,
            'indexed_content_hash' => str_repeat('b', 64),
            'current_source_hash' => str_repeat('b', 64),
            'similarity' => 0.9,
            'eligible' => true,
            'rejection_reason_code' => 'eligible',
        ]]);
        $documents = Mockery::mock(PublicKnowledgeDocumentBuilder::class);
        $documents->shouldReceive('iterateEligibleDocuments')->twice()->andReturnUsing(static function (): \Generator {
            yield ['document_key' => 'property:13', 'document_type' => 'property', 'content' => 'PRIVATE CONTENT MUST NOT BE REPORTED'];
        });

        $adapter = new RagRetrievalEvaluationAdapter($search, $revalidation, $documents, new SemanticRetrievalEvaluator);
        $report = $adapter->evaluateLive($this->dataset(), true);

        $this->assertEqualsWithDelta(0.0, $report['raw_vector_retrieval']['metrics']['hit_rate_at_1'], 0.000001);
        $this->assertEqualsWithDelta(1.0, $report['post_sql_revalidation']['metrics']['ndcg_at_5'], 0.000001);
        $this->assertLessThan($report['post_sql_revalidation']['metrics']['ndcg_at_5'], $report['raw_vector_retrieval']['metrics']['ndcg_at_5']);
        $this->assertSame(1, $report['raw_vector_retrieval']['retrieval_question_count']);
        $this->assertSame(['sql-only'], $report['raw_vector_retrieval']['sql_routed_question_ids']);
        $this->assertSame(1, $report['candidate_decisions']['positive'][1]['eligible_rank']);
        $this->assertSame(2, $report['candidate_decisions']['positive'][1]['raw_rank']);
        $expectedCorpusHash = hash('sha256', json_encode([[
            'document_id' => 'property:13',
            'document_type' => 'property',
            'content' => 'PRIVATE CONTENT MUST NOT BE REPORTED',
        ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR));
        $this->assertSame($expectedCorpusHash, $report['raw_vector_retrieval']['corpus_sha256']);
        $this->assertSame($report['raw_vector_retrieval']['corpus_sha256'], $report['post_sql_revalidation']['corpus_sha256']);
        $this->assertStringNotContainsString('PRIVATE CONTENT MUST NOT BE REPORTED', json_encode($report, JSON_THROW_ON_ERROR));
    }

    public function test_adapter_requires_explicit_live_opt_in_and_reviewed_semantic_labels(): void
    {
        $search = Mockery::mock(RagSemanticVectorSearchService::class);
        $search->shouldReceive('search')->never();
        $revalidation = Mockery::mock(RagCandidateRevalidationService::class);
        $documents = $this->snapshotBuilder();
        $adapter = new RagRetrievalEvaluationAdapter($search, $revalidation, $documents, new SemanticRetrievalEvaluator);

        try {
            $adapter->evaluateLive($this->dataset(), false);
            $this->fail('Expected live evaluation opt-in to be required.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('explicit opt-in', $exception->getMessage());
        }

        try {
            $adapter->evaluateLive($this->dataset(false), true);
            $this->fail('Expected unreviewed relevance labels to be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('not human-reviewed', $exception->getMessage());
        }
    }

    public function test_invalid_datasets_and_top_k_fail_preflight_before_retrieval(): void
    {
        $mutations = [
            static function (array $dataset): array {
                $dataset['questions'][] = $dataset['questions'][0];

                return $dataset;
            },
            static function (array $dataset): array {
                $dataset['questions'][0]['relevant_document_ids'] = ['property:404'];

                return $dataset;
            },
            static function (array $dataset): array {
                $dataset['questions'][0]['retrieval_mode'] = 'unknown';

                return $dataset;
            },
            static function (array $dataset): array {
                $dataset['questions'][0]['relevance_reviewed'] = false;

                return $dataset;
            },
            static function (array $dataset): array {
                unset($dataset['dataset_revision']);

                return $dataset;
            },
        ];

        foreach ($mutations as $mutate) {
            $search = Mockery::mock(RagSemanticVectorSearchService::class);
            $search->shouldReceive('search')->never();
            $adapter = new RagRetrievalEvaluationAdapter(
                $search,
                Mockery::mock(RagCandidateRevalidationService::class),
                $this->snapshotBuilder(),
                new SemanticRetrievalEvaluator,
            );
            try {
                $adapter->evaluateLive($mutate($this->dataset()), true);
                $this->fail('Malformed evaluation cases must fail preflight.');
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }

        config(['chatbot-rag.semantic_search.maximum_top_k' => 5]);
        $search = Mockery::mock(RagSemanticVectorSearchService::class);
        $search->shouldReceive('search')->never();
        $adapter = new RagRetrievalEvaluationAdapter(
            $search,
            Mockery::mock(RagCandidateRevalidationService::class),
            $this->snapshotBuilder(),
            new SemanticRetrievalEvaluator,
        );
        try {
            $adapter->evaluateLive($this->dataset(), true, 6);
            $this->fail('Out-of-bounds topK must fail preflight.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('topK', $exception->getMessage());
        }
    }

    public function test_snapshot_change_returns_invalid_status_after_retrieval(): void
    {
        $search = Mockery::mock(RagSemanticVectorSearchService::class);
        $search->shouldReceive('search')->once()->andReturn([[
            'document_key' => 'property:13', 'document_type' => 'property', 'source_type' => 'property',
            'source_id' => 13, 'similarity' => 0.9, 'content_hash' => str_repeat('b', 64),
        ]]);
        $revalidation = Mockery::mock(RagCandidateRevalidationService::class);
        $revalidation->shouldReceive('evaluateCandidates')->once()->andReturn([[
            'document_key' => 'property:13', 'raw_rank' => 1, 'eligible_rank' => 1,
            'indexed_content_hash' => str_repeat('b', 64), 'current_source_hash' => str_repeat('b', 64),
            'similarity' => 0.9, 'eligible' => true, 'rejection_reason_code' => 'eligible',
        ]]);
        $documents = Mockery::mock(PublicKnowledgeDocumentBuilder::class);
        $documents->shouldReceive('iterateEligibleDocuments')->twice()->andReturn(
            $this->snapshotGenerator('before'),
            $this->snapshotGenerator('after'),
        );

        $report = (new RagRetrievalEvaluationAdapter($search, $revalidation, $documents, new SemanticRetrievalEvaluator))
            ->evaluateLive($this->dataset(), true);

        $this->assertSame('snapshot_changed_during_evaluation', $report['status']);
        $this->assertFalse($report['valid']);
        $this->assertNotSame($report['sqlite_public_document_snapshot_sha256_before'], $report['sqlite_public_document_snapshot_sha256_after']);
        $this->assertArrayNotHasKey('raw_vector_retrieval', $report);
    }

    public function test_eligible_candidate_outside_current_corpus_is_rejected(): void
    {
        $search = Mockery::mock(RagSemanticVectorSearchService::class);
        $search->shouldReceive('search')->once()->andReturn([[
            'document_key' => 'property:404', 'document_type' => 'property', 'source_type' => 'property',
            'source_id' => 404, 'similarity' => 0.9, 'content_hash' => str_repeat('c', 64),
        ]]);
        $revalidation = Mockery::mock(RagCandidateRevalidationService::class);
        $revalidation->shouldReceive('evaluateCandidates')->once()->andReturn([[
            'document_key' => 'property:404', 'raw_rank' => 1, 'eligible_rank' => 1,
            'indexed_content_hash' => str_repeat('c', 64), 'current_source_hash' => str_repeat('c', 64),
            'similarity' => 0.9, 'eligible' => true, 'rejection_reason_code' => 'eligible',
        ]]);

        $this->expectException(LogicException::class);
        (new RagRetrievalEvaluationAdapter($search, $revalidation, $this->snapshotBuilder(), new SemanticRetrievalEvaluator))
            ->evaluateLive($this->dataset(), true);
    }

    private function dataset(bool $reviewed = true): array
    {
        return [
            'dataset_revision' => 'test-live-cases-v1',
            'questions' => [
                [
                    'id' => 'positive',
                    'question' => 'public apartment?',
                    'retrieval_mode' => 'semantic',
                    'relevant_document_ids' => ['property:13'],
                    'is_negative' => false,
                    'relevance_reviewed' => $reviewed,
                ],
                [
                    'id' => 'sql-only',
                    'question' => 'price exact match',
                    'retrieval_mode' => 'sql',
                    'relevant_document_ids' => [],
                    'is_negative' => false,
                ],
            ],
        ];
    }

    private function snapshotBuilder(): PublicKnowledgeDocumentBuilder
    {
        $documents = Mockery::mock(PublicKnowledgeDocumentBuilder::class);
        $documents->shouldReceive('iterateEligibleDocuments')->zeroOrMoreTimes()->andReturnUsing(fn () => $this->snapshotGenerator());

        return $documents;
    }

    private function snapshotGenerator(string $content = 'CURRENT PUBLIC CONTENT'): \Generator
    {
        yield ['document_key' => 'property:13', 'document_type' => 'property', 'content' => $content];
    }
}
