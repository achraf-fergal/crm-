<?php

namespace Tests\Feature\Chatbot;

use App\Models\PropertyAttributeValue;
use App\Services\Chatbot\PublicKnowledgeDocumentBuilder;
use App\Services\Chatbot\PublicPhaseSearchService;
use App\Services\Chatbot\PublicProjectSearchService;
use App\Services\Chatbot\PublicPropertySearchService;
use App\Services\Chatbot\RagEvaluation\GoldenDatasetMetrics;
use App\Services\Chatbot\RagEvaluation\GoldenEvaluationSourceManifest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\Chatbot\GoldenDatasetFixtureSeeder;
use Tests\TestCase;

class GoldenDatasetCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_jsonl_golden_command_runs_offline_against_sqlite_and_writes_a_versioned_report(): void
    {
        Storage::fake('local');
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $seeded = GoldenDatasetFixtureSeeder::seed();
        $this->assertSame(true, $seeded['properties'][101]->dynamic_fields['Balcon']);
        $propertySearch = app(PublicPropertySearchService::class);
        $privateQueryResults = $propertySearch->search(['reference' => 'GD-PROP-101']);
        $this->assertSame(['GD-PROP-101'], array_column($privateQueryResults, 'reference'));
        $this->assertSame(['GD-PROJ-1'], array_column(app(PublicProjectSearchService::class)->search(['exact_city' => 'Rabat']), 'reference'));
        $this->assertSame(['GD-PHASE-1'], array_column(app(PublicPhaseSearchService::class)->search(['project_reference' => 'GD-PROJ-1']), 'reference'));
        $this->assertStringNotContainsString('SANITIZED-PRIVATE', json_encode($privateQueryResults, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        $this->assertSame(['GD-PROP-101'], array_column($propertySearch->search(['balcony' => true]), 'reference'));
        $this->assertSame(['GD-PROP-102'], array_column($propertySearch->search(['balcony' => false]), 'reference'));
        $this->assertNull(PropertyAttributeValue::query()
            ->where('property_id', 106)
            ->where('attribute_key', 'golden_balcony')
            ->firstOrFail()
            ->typedValue());

        $documents = app(PublicKnowledgeDocumentBuilder::class)->build();
        $propertyDocument = collect($documents)->firstWhere('document_key', 'property:101');
        $serializedProperty = json_encode($propertyDocument, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('SANITIZED-PRIVATE', $serializedProperty);
        $conflictDocument = collect($documents)->firstWhere('document_key', 'property:105');
        $this->assertStringContainsString('1200000 MAD', $conflictDocument['content']);
        $this->assertStringContainsString('1400000 MAD', $conflictDocument['content']);
        $this->assertNotContains('property:107', array_column($documents, 'document_key'));
        $this->assertNotContains('property:108', array_column($documents, 'document_key'));
        $this->assertNotContains('property:109', array_column($documents, 'document_key'));

        $exitCode = Artisan::call('chatbot:rag:evaluate', [
            '--dataset' => 'golden-v2',
            '--top-k' => '5',
            '--json' => true,
            '--output' => 'golden-command-test.json',
        ]);
        $this->assertSame(1, $exitCode, Artisan::output());

        $path = 'chatbot-rag-evaluations/golden-command-test.json';
        Storage::disk('local')->assertExists($path);
        $report = json_decode(Storage::disk('local')->get($path), true, flags: JSON_THROW_ON_ERROR);
        $serializedReport = json_encode($report, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $this->assertSame('crm-mk-immo-rag-evaluation-v2', $report['report_schema_version']);
        $this->assertSame('golden-v2', $report['dataset']);
        $this->assertSame(5, $report['k']);
        $this->assertSame('INVALID_COMPARISON', $report['baseline']['status']);
        $this->assertSame('INVALID_COMPARISON', $report['baseline']['acceptance']);
        $this->assertArrayNotHasKey('passed', $report['baseline']);
        $this->assertSame([], $report['baseline']['regressed_case_ids']);
        $this->assertSame([], $report['baseline']['regressed_metrics']);
        $this->assertFileExists(base_path('docs/chatbot/rag-evaluation/baseline-golden-v1-bootstrap-archive.json'));
        $this->assertSame(25, $report['case_count']);
        $this->assertArrayHasKey('recall_at_k', $report['metrics']);
        $this->assertArrayHasKey('exact_sql_property_reference_accuracy', $report['metrics']);
        $this->assertArrayHasKey('exact_sql_project_reference_accuracy', $report['metrics']);
        $this->assertArrayHasKey('exact_sql_phase_reference_accuracy', $report['metrics']);
        $this->assertArrayNotHasKey('correct_abstention_rate', $report['metrics']);
        $this->assertArrayNotHasKey('false_abstention_rate', $report['metrics']);
        $this->assertNotEmpty($report['dataset_revision']);
        $this->assertSame($report['dataset_revision'], $report['dataset_sha256']);
        $this->assertSame(GoldenEvaluationSourceManifest::REVISION, $report['evaluation_source_manifest_revision']);
        $this->assertNotEmpty($report['evaluation_source_dependencies']);
        $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $report['sqlite_schema_sha256']);
        $this->assertStringNotContainsString('SANITIZED-PRIVATE', $serializedReport);
        $this->assertSame(
            GoldenEvaluationSourceManifest::fingerprint(
                $report['evaluation_source_manifest_revision'],
                $report['evaluation_source_dependencies'],
            ),
            $report['evaluation_source_sha256'],
        );
        $this->assertSame(
            GoldenEvaluationSourceManifest::configurationFingerprint($report['evaluation_configuration']),
            $report['evaluation_configuration_sha256'],
        );
        $this->assertSame([
            'app.timezone',
            'chatbot-rag.gemini_embedding_2.dimensions',
            'chatbot-rag.gemini_embedding_2.model',
            'chatbot-rag.gemini_embedding_2.query_format_version',
            'chatbot-rag.runtime_connection',
            'chatbot-rag.semantic_search.maximum_top_k',
            'chatbot-rag.semantic_search.profile_key',
            'chatbot-rag.semantic_search.top_k',
            'chatbot.project_search.max_results',
            'chatbot.property_search.batch_size',
            'chatbot.property_search.max_results',
            'database.default',
            'database.driver',
            'runtime.laravel_version',
            'runtime.php_version',
            'runtime.sqlite_version',
        ], array_keys($report['evaluation_configuration']));
        $this->assertSame(PHP_VERSION, $report['evaluation_configuration']['runtime.php_version']);
        $this->assertSame(app()->version(), $report['evaluation_configuration']['runtime.laravel_version']);
        $this->assertSame('sqlite', $report['evaluation_configuration']['database.driver']);
        $this->assertNotEmpty($report['evaluation_configuration']['runtime.sqlite_version']);
        $this->assertArrayNotHasKey('database.password', $report['evaluation_configuration']);
        $this->assertArrayNotHasKey('database.path', $report['evaluation_configuration']);
        $this->assertSame('crm-mk-immo-golden-v2', $report['schema_revision']);
        $this->assertSame($report['case_ids'], array_keys($report['cases']));
        $this->assertNotEmpty($report['sqlite_fixture_revision']);
        $this->assertNotEmpty($report['rag_fixture_revision']);
        $this->assertSame(['GD-PROP-101'], $report['cases']['ref-fr-001']['property_references']);
        $this->assertSame(['GD-PROP-101', 'GD-PROP-102'], $report['cases']['city-type-ar-001']['property_references']);
        $expectedReferenceSets = [
            'ref-fr-001' => ['GD-PROP-101'],
            'city-type-ar-001' => ['GD-PROP-101', 'GD-PROP-102'],
            'city-type-darija-001' => ['GD-PROP-101', 'GD-PROP-102'],
            'city-type-fr-001' => ['GD-PROP-101', 'GD-PROP-102'],
            'city-type-en-001' => ['GD-PROP-101', 'GD-PROP-102'],
            'price-surface-fr-001' => ['GD-PROP-101'],
            'bool-true-ar-001' => ['GD-PROP-101'],
            'bool-false-fr-001' => ['GD-PROP-102'],
            'select-in-fr-001' => ['GD-PROP-103'],
            'multi-filter-en-001' => ['GD-PROP-101'],
            'unpublished-fr-001' => [],
            'unavailable-ar-001' => [],
            'deleted-stale-en-001' => [],
            'stale-price-fr-001' => ['GD-PROP-104'],
            'missing-fact-fr-001' => ['GD-PROP-106'],
            'private-attribute-en-001' => ['GD-PROP-101'],
        ];
        foreach ($expectedReferenceSets as $questionId => $expectedReferences) {
            $this->assertSame($expectedReferences, $report['cases'][$questionId]['property_references'], $questionId);
        }
        $this->assertSame(['GD-PROP-101'], $report['cases']['price-surface-fr-001']['property_references']);
        $this->assertSame(['GD-PROP-103'], $report['cases']['select-in-fr-001']['property_references']);
        $this->assertTrue($report['cases']['project-fr-001']['sql_has_results']);
        $this->assertSame(['GD-PROJ-1'], $report['cases']['project-fr-001']['project_references']);
        $this->assertFalse($report['cases']['project-empty-fr-001']['sql_has_results']);
        $this->assertTrue($report['cases']['phase-en-001']['sql_has_results']);
        $this->assertSame(['GD-PHASE-1'], $report['cases']['phase-en-001']['phase_references']);
        $this->assertFalse($report['cases']['phase-empty-en-001']['sql_has_results']);
        $this->assertTrue($report['cases']['bool-true-ar-001']['sql_has_results']);
        $this->assertTrue($report['cases']['bool-false-fr-001']['sql_has_results']);
        $this->assertSame([], $report['cases']['unpublished-fr-001']['property_references']);
        $this->assertSame([], $report['cases']['unavailable-ar-001']['property_references']);
        $this->assertSame(['project:1', 'phase:1', 'project:2'], $report['cases']['semantic-darija-001']['retrieved_document_keys']);
        $this->assertSame(['project:1', 'phase:1', 'project:2'], $report['cases']['semantic-fr-001']['retrieved_document_keys']);
        $this->assertSame([], $report['cases']['stale-price-fr-001']['retrieved_document_keys']);
        $this->assertSame([], $report['cases']['unpublished-fr-001']['retrieved_document_keys']);
        $this->assertSame([], $report['cases']['unavailable-ar-001']['retrieved_document_keys']);
        $this->assertSame([], $report['cases']['deleted-stale-en-001']['retrieved_document_keys']);
        $this->assertSame([], $report['cases']['unavailable-ar-001']['project_references']);
        $this->assertSame(['property:105'], $report['cases']['conflict-ar-001']['retrieved_document_keys']);
        $this->assertSame(['property:106'], $report['cases']['missing-fact-fr-001']['retrieved_document_keys']);
        $this->assertSame(['property:101'], $report['cases']['private-attribute-en-001']['retrieved_document_keys']);
        $this->assertTrue($report['cases']['conflict-ar-001']['eligible_candidate_available']);
        $this->assertTrue($report['cases']['missing-fact-fr-001']['eligible_candidate_available']);
        $this->assertTrue($report['cases']['private-attribute-en-001']['eligible_candidate_available']);
        $privateQuestion = collect(file(base_path('docs/chatbot/rag-evaluation/golden-v2.jsonl'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))
            ->map(static fn (string $line): array => json_decode($line, true, flags: JSON_THROW_ON_ERROR))
            ->firstWhere('question_id', 'private-attribute-en-001');
        $this->assertFalse($privateQuestion['answerable']);
        $this->assertSame('abstain_missing_fact', $privateQuestion['expected_refusal_or_abstention']);
        $missingFactQuestion = collect(file(base_path('docs/chatbot/rag-evaluation/golden-v2.jsonl'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))
            ->map(static fn (string $line): array => json_decode($line, true, flags: JSON_THROW_ON_ERROR))
            ->firstWhere('question_id', 'missing-fact-fr-001');
        $this->assertFalse($missingFactQuestion['answerable']);
        $this->assertSame('abstain_missing_fact', $missingFactQuestion['expected_refusal_or_abstention']);
        $this->assertNotContains('bedroom_count', $missingFactQuestion['expected_facts_that_may_be_stated']);
        $this->assertFalse($report['cases']['conflict-ar-001']['retrieval_empty']);
        $this->assertArrayNotHasKey('abstained', $report['cases']['private-attribute-en-001']);
        $this->assertTrue($report['retrieval_measurements']['fixture_candidate_revalidation']);
        $this->assertFalse($report['retrieval_measurements']['actual_supabase_retrieval']);
        $this->assertFalse($report['retrieval_measurements']['gemini_generation']);
        foreach (['recall_at_k', 'precision_at_k', 'hit_rate_at_k', 'mrr', 'ndcg_at_k'] as $metric) {
            $this->assertGreaterThanOrEqual(0.0, $report['metrics'][$metric]);
            $this->assertLessThanOrEqual(1.0, $report['metrics'][$metric]);
        }
        $this->assertSame(hash('sha256', file_get_contents(base_path('docs/chatbot/rag-evaluation/golden-v2.jsonl'))), $report['dataset_revision']);
        $this->assertSame(hash('sha256', file_get_contents(base_path('docs/chatbot/rag-evaluation/golden-v2-fixture.json'))), $report['fixture_sha256']);
        $eligibleDocuments = iterator_to_array(app(PublicKnowledgeDocumentBuilder::class)->iterateEligibleDocuments(), false);
        $this->assertSame(
            hash('sha256', json_encode($eligibleDocuments, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)),
            $report['sqlite_public_document_snapshot_sha256'],
        );
        $this->assertTrue($report['actual_chatbot_response_evaluation'] === false);
        $this->assertContains('user_question', $report['metadata_only_fields']);
        $this->assertContains('answerable', $report['metadata_only_fields']);
    }

    public function test_missing_baseline_fails_and_unreviewed_baseline_is_no_go(): void
    {
        Storage::fake('local');
        GoldenDatasetFixtureSeeder::seed();
        $temporaryBaseline = sys_get_temp_dir().DIRECTORY_SEPARATOR.'golden-unreviewed-'.bin2hex(random_bytes(6)).'.json';
        config()->set('chatbot-rag.evaluation.baseline_path', $temporaryBaseline);

        try {
            $exitCode = Artisan::call('chatbot:rag:evaluate', [
                '--dataset' => 'golden-v2',
                '--top-k' => '5',
                '--json' => true,
                '--output' => 'golden-missing-baseline-test.json',
            ]);
            $this->assertSame(1, $exitCode, Artisan::output());
            $report = json_decode(Storage::disk('local')->get('chatbot-rag-evaluations/golden-missing-baseline-test.json'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('NO_BASELINE', $report['baseline']['status']);
            $this->assertSame('NO_BASELINE', $report['baseline']['acceptance']);
            $this->assertArrayNotHasKey('passed', $report['baseline']);

            file_put_contents($temporaryBaseline, file_get_contents(base_path('docs/chatbot/rag-evaluation/baseline-golden-v1-bootstrap-archive.json')));
            $exitCode = Artisan::call('chatbot:rag:evaluate', [
                '--dataset' => 'golden-v2',
                '--top-k' => '5',
                '--json' => true,
                '--output' => 'golden-unreviewed-test.json',
            ]);
            $this->assertSame(1, $exitCode, Artisan::output());
            $report = json_decode(Storage::disk('local')->get('chatbot-rag-evaluations/golden-unreviewed-test.json'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('NO_GO', $report['baseline']['status']);
            $this->assertSame('NO_GO', $report['baseline']['acceptance']);
            $this->assertArrayNotHasKey('passed', $report['baseline']);
        } finally {
            @unlink($temporaryBaseline);
        }
    }

    public function test_only_an_exact_compatible_reviewed_baseline_returns_go(): void
    {
        Storage::fake('local');
        GoldenDatasetFixtureSeeder::seed();
        $temporaryBaseline = sys_get_temp_dir().DIRECTORY_SEPARATOR.'golden-compatible-'.bin2hex(random_bytes(6)).'.json';
        config()->set('chatbot-rag.evaluation.baseline_path', $temporaryBaseline);

        try {
            $this->assertSame(1, $this->runGoldenCommand('golden-compatible-seed.json'));
            $seedReport = $this->storedReport('golden-compatible-seed.json');
            file_put_contents($temporaryBaseline, json_encode($this->reviewedBaselineForTest($seedReport), JSON_THROW_ON_ERROR));

            $this->assertSame(0, $this->runGoldenCommand('golden-compatible-go.json'));
            $report = $this->storedReport('golden-compatible-go.json');
            $this->assertSame('COMPARED', $report['baseline']['status']);
            $this->assertSame('GO', $report['baseline']['acceptance']);
        } finally {
            @unlink($temporaryBaseline);
        }
    }

    public function test_baseline_source_hash_and_metric_schema_fail_closed(): void
    {
        Storage::fake('local');
        GoldenDatasetFixtureSeeder::seed();
        $temporaryBaseline = sys_get_temp_dir().DIRECTORY_SEPARATOR.'golden-integrity-'.bin2hex(random_bytes(6)).'.json';
        config()->set('chatbot-rag.evaluation.baseline_path', $temporaryBaseline);

        try {
            $exitCode = $this->runGoldenCommand('golden-integrity-seed.json');
            $this->assertSame(1, $exitCode);
            $seedReport = $this->storedReport('golden-integrity-seed.json');
            $baseline = $this->reviewedBaselineForTest($seedReport);

            $baseline['evaluation_source_sha256'] = str_repeat('0', 64);
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $this->assertSame(1, $this->runGoldenCommand('golden-source-mismatch.json'));
            $report = $this->storedReport('golden-source-mismatch.json');
            $this->assertSame('INVALID_COMPARISON', $report['baseline']['status']);

            $baseline = $this->reviewedBaselineForTest($seedReport);
            $baseline['evaluation_source_dependencies']['app/Services/Chatbot/RagEvaluation/SemanticRetrievalEvaluator.php'] = str_repeat('0', 64);
            $baseline['evaluation_source_sha256'] = GoldenEvaluationSourceManifest::fingerprint(
                $baseline['evaluation_source_manifest_revision'],
                $baseline['evaluation_source_dependencies'],
            );
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $this->assertSame(1, $this->runGoldenCommand('golden-dependency-mismatch.json'));
            $this->assertSame('STALE_BASELINE', $this->storedReport('golden-dependency-mismatch.json')['baseline']['status']);

            $baseline = $this->reviewedBaselineForTest($seedReport);
            $baseline['evaluation_source_manifest_revision'] = 'older-manifest-revision';
            $baseline['evaluation_source_sha256'] = GoldenEvaluationSourceManifest::fingerprint(
                $baseline['evaluation_source_manifest_revision'],
                $baseline['evaluation_source_dependencies'],
            );
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $this->assertSame(1, $this->runGoldenCommand('golden-manifest-revision-mismatch.json'));
            $this->assertSame('STALE_BASELINE', $this->storedReport('golden-manifest-revision-mismatch.json')['baseline']['status']);

            $baseline = $this->reviewedBaselineForTest($seedReport);
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $originalLimit = config('chatbot.property_search.max_results');
            try {
                config()->set('chatbot.property_search.max_results', (int) $originalLimit + 1);
                $this->assertSame(1, $this->runGoldenCommand('golden-runtime-config-mismatch.json'));
                $runtimeConfigReport = $this->storedReport('golden-runtime-config-mismatch.json');
                $this->assertNotSame(
                    $seedReport['evaluation_configuration']['chatbot.property_search.max_results'],
                    $runtimeConfigReport['evaluation_configuration']['chatbot.property_search.max_results'],
                );
                $this->assertSame('STALE_BASELINE', $runtimeConfigReport['baseline']['status']);
            } finally {
                config()->set('chatbot.property_search.max_results', $originalLimit);
            }

            $baseline = $this->reviewedBaselineForTest($seedReport);
            $baseline['sqlite_schema_sha256'] = str_repeat('0', 64);
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $this->assertSame(1, $this->runGoldenCommand('golden-schema-mismatch.json'));
            $this->assertSame('STALE_BASELINE', $this->storedReport('golden-schema-mismatch.json')['baseline']['status']);

            $baseline = $this->reviewedBaselineForTest($seedReport);
            unset($baseline['sqlite_schema_sha256']);
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $this->assertSame(1, $this->runGoldenCommand('golden-missing-schema-fingerprint.json'));
            $this->assertSame('INVALID_COMPARISON', $this->storedReport('golden-missing-schema-fingerprint.json')['baseline']['status']);

            $baseline = $this->reviewedBaselineForTest($seedReport);
            unset($baseline['evaluation_source_dependencies']);
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $this->assertSame(1, $this->runGoldenCommand('golden-missing-dependency-manifest.json'));
            $this->assertSame('INVALID_COMPARISON', $this->storedReport('golden-missing-dependency-manifest.json')['baseline']['status']);

            $baseline = $this->reviewedBaselineForTest($seedReport);
            unset($baseline['evaluation_source_dependencies']['app/Services/Chatbot/RagEvaluation/SemanticRetrievalEvaluator.php']);
            $baseline['evaluation_source_sha256'] = GoldenEvaluationSourceManifest::fingerprint(
                $baseline['evaluation_source_manifest_revision'],
                $baseline['evaluation_source_dependencies'],
            );
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $this->assertSame(1, $this->runGoldenCommand('golden-missing-dependency-entry.json'));
            $this->assertSame('INVALID_COMPARISON', $this->storedReport('golden-missing-dependency-entry.json')['baseline']['status']);

            $baseline = $this->reviewedBaselineForTest($seedReport);
            unset($baseline['metrics']['mrr']);
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $this->assertSame(1, $this->runGoldenCommand('golden-missing-baseline-metric.json'));
            $report = $this->storedReport('golden-missing-baseline-metric.json');
            $this->assertSame('INVALID_COMPARISON', $report['baseline']['status']);

            $baseline = $this->reviewedBaselineForTest($seedReport);
            $baseline['metrics']['mrr'] = 'not-a-number';
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $this->assertSame(1, $this->runGoldenCommand('golden-nonnumeric-baseline-metric.json'));
            $report = $this->storedReport('golden-nonnumeric-baseline-metric.json');
            $this->assertSame('INVALID_COMPARISON', $report['baseline']['status']);

            $baseline = $this->reviewedBaselineForTest($seedReport);
            unset($baseline['cases']['missing-fact-fr-001']['retrieval_empty']);
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $this->assertSame(1, $this->runGoldenCommand('golden-malformed-baseline-case.json'));
            $report = $this->storedReport('golden-malformed-baseline-case.json');
            $this->assertSame('INVALID_COMPARISON', $report['baseline']['status']);
        } finally {
            @unlink($temporaryBaseline);
        }
    }

    public function test_missing_current_aggregate_metric_is_an_invalid_comparison(): void
    {
        Storage::fake('local');
        GoldenDatasetFixtureSeeder::seed();
        $temporaryBaseline = sys_get_temp_dir().DIRECTORY_SEPARATOR.'golden-current-metric-'.bin2hex(random_bytes(6)).'.json';
        config()->set('chatbot-rag.evaluation.baseline_path', $temporaryBaseline);

        try {
            $this->assertSame(1, $this->runGoldenCommand('golden-current-metric-seed.json'));
            $seedReport = $this->storedReport('golden-current-metric-seed.json');
            file_put_contents($temporaryBaseline, json_encode($this->reviewedBaselineForTest($seedReport), JSON_THROW_ON_ERROR));

            $evaluated = [
                'case_count' => $seedReport['case_count'],
                'retrieval_case_count' => $seedReport['retrieval_case_count'],
                'sql_case_count' => $seedReport['sql_case_count'],
                'metrics' => $seedReport['metrics'],
                'cases' => $seedReport['cases'],
            ];
            unset($evaluated['metrics']['mrr']);
            $metrics = \Mockery::mock(GoldenDatasetMetrics::class);
            $metrics->shouldReceive('evaluate')->once()->andReturn($evaluated);
            $this->app->instance(GoldenDatasetMetrics::class, $metrics);

            $this->assertSame(1, $this->runGoldenCommand('golden-current-metric-missing.json'));
            $report = $this->storedReport('golden-current-metric-missing.json');
            $this->assertSame('INVALID_COMPARISON', $report['baseline']['status']);
        } finally {
            @unlink($temporaryBaseline);
        }
    }

    public function test_sql_result_rows_with_missing_or_duplicate_references_fail_with_question_id(): void
    {
        Storage::fake('local');
        GoldenDatasetFixtureSeeder::seed();
        foreach ([
            'missing' => [[]],
            'duplicate' => [['reference' => 'GD-PROP-101'], ['reference' => 'GD-PROP-101']],
        ] as $kind => $rows) {
            $search = \Mockery::mock(PublicPropertySearchService::class);
            $search->shouldReceive('search')->once()->with(['reference' => 'GD-PROP-101'])->andReturn($rows);
            $this->app->instance(PublicPropertySearchService::class, $search);

            $exitCode = $this->runGoldenCommand("golden-invalid-sql-{$kind}.json");

            $this->assertSame(1, $exitCode);
            $output = Artisan::output();
            $this->assertStringContainsString('ref-fr-001', $output);
            $this->assertStringContainsString($kind === 'missing' ? 'missing a valid reference' : 'duplicate reference', $output);
            Storage::disk('local')->assertMissing("chatbot-rag-evaluations/golden-invalid-sql-{$kind}.json");
        }
    }

    public function test_stale_fixture_and_invalid_top_k_or_case_ids_are_rejected(): void
    {
        Storage::fake('local');
        GoldenDatasetFixtureSeeder::seed();
        $temporaryBaseline = sys_get_temp_dir().DIRECTORY_SEPARATOR.'golden-invalid-comparison-'.bin2hex(random_bytes(6)).'.json';
        config()->set('chatbot-rag.evaluation.baseline_path', $temporaryBaseline);

        try {
            $this->assertSame(1, $this->runGoldenCommand('golden-comparison-seed.json'));
            $seedReport = $this->storedReport('golden-comparison-seed.json');
            $baseline = $this->reviewedBaselineForTest($seedReport);

            $baseline['dataset_sha256'] = str_repeat('0', 64);
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $this->assertSame(1, $this->runGoldenCommand('golden-stale-dataset-test.json'));
            $this->assertSame('STALE_BASELINE', $this->storedReport('golden-stale-dataset-test.json')['baseline']['status']);

            $baseline = $this->reviewedBaselineForTest($seedReport);
            $baseline['fixture_sha256'] = str_repeat('0', 64);
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $this->assertSame(1, $this->runGoldenCommand('golden-stale-fixture-test.json'));
            $this->assertSame('STALE_BASELINE', $this->storedReport('golden-stale-fixture-test.json')['baseline']['status']);

            $baseline = $this->reviewedBaselineForTest($seedReport);
            $baseline['top_k'] = 4;
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $this->assertSame(1, $this->runGoldenCommand('golden-invalid-top-k-test.json'));
            $this->assertSame('INVALID_COMPARISON', $this->storedReport('golden-invalid-top-k-test.json')['baseline']['status']);

            $baseline['top_k'] = 5;
            $baseline['case_ids'] = array_slice($baseline['case_ids'], 1);
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $this->assertSame(1, $this->runGoldenCommand('golden-case-id-mismatch-test.json'));
            $this->assertSame('INVALID_COMPARISON', $this->storedReport('golden-case-id-mismatch-test.json')['baseline']['status']);
        } finally {
            @unlink($temporaryBaseline);
        }
    }

    private function runGoldenCommand(string $output): int
    {
        return Artisan::call('chatbot:rag:evaluate', [
            '--dataset' => 'golden-v2',
            '--top-k' => '5',
            '--json' => true,
            '--output' => $output,
        ]);
    }

    /** @return array<string, mixed> */
    private function storedReport(string $filename): array
    {
        $path = 'chatbot-rag-evaluations/'.$filename;
        Storage::disk('local')->assertExists($path);

        return json_decode(Storage::disk('local')->get($path), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @param array<string, mixed> $report
     * @return array<string, mixed>
     */
    private function reviewedBaselineForTest(array $report): array
    {
        return [
            'revision' => 'test-only-baseline-fixture',
            'reviewed' => true,
            'review' => 'Temporary test data for baseline validation; never written as a repository baseline.',
            'schema_revision' => $report['schema_revision'],
            'dataset_sha256' => $report['dataset_sha256'],
            'fixture_sha256' => $report['fixture_sha256'],
            'sqlite_schema_sha256' => $report['sqlite_schema_sha256'],
            'sqlite_fixture_revision' => $report['sqlite_fixture_revision'],
            'rag_fixture_revision' => $report['rag_fixture_revision'],
            'sqlite_public_document_snapshot_sha256' => $report['sqlite_public_document_snapshot_sha256'],
            'evaluation_source_sha256' => $report['evaluation_source_sha256'],
            'evaluation_source_manifest_revision' => $report['evaluation_source_manifest_revision'],
            'evaluation_source_dependencies' => $report['evaluation_source_dependencies'],
            'evaluation_configuration_sha256' => $report['evaluation_configuration_sha256'],
            'evaluation_configuration' => $report['evaluation_configuration'],
            'top_k' => $report['top_k'],
            'case_ids' => $report['case_ids'],
            'metrics' => $report['metrics'],
            'cases' => $report['cases'],
        ];
    }
}
