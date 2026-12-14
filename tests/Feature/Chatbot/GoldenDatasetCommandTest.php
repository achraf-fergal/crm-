<?php

namespace Tests\Feature\Chatbot;

use App\Models\PropertyAttributeValue;
use App\Services\Chatbot\PublicKnowledgeDocumentBuilder;
use App\Services\Chatbot\PublicPhaseSearchService;
use App\Services\Chatbot\PublicProjectSearchService;
use App\Services\Chatbot\PublicPropertySearchService;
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

        $this->assertSame('crm-mk-immo-rag-evaluation-v2', $report['report_schema_version']);
        $this->assertSame('golden-v2', $report['dataset']);
        $this->assertSame(5, $report['k']);
        $this->assertSame('STALE_BASELINE', $report['baseline']['status']);
        $this->assertSame('STALE_BASELINE', $report['baseline']['acceptance']);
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
        $this->assertTrue($report['cases']['conflict-ar-001']['evidence_available']);
        $this->assertTrue($report['cases']['missing-fact-fr-001']['evidence_available']);
        $this->assertTrue($report['cases']['private-attribute-en-001']['evidence_available']);
        $this->assertFalse($report['cases']['conflict-ar-001']['retrieval_empty']);
        $this->assertTrue($report['cases']['private-attribute-en-001']['evidence_available']);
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

    public function test_unreviewed_baseline_is_reported_as_no_baseline(): void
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
            $this->assertSame(0, $exitCode, Artisan::output());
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

    public function test_different_top_k_is_an_invalid_baseline_comparison(): void
    {
        Storage::fake('local');
        GoldenDatasetFixtureSeeder::seed();
        $baseline = json_decode(file_get_contents(base_path('docs/chatbot/rag-evaluation/baseline-golden-v1-reviewed.json')), true, flags: JSON_THROW_ON_ERROR);
        $fixtureJson = file_get_contents(base_path('docs/chatbot/rag-evaluation/golden-v2-fixture.json'));
        $datasetJsonl = file_get_contents(base_path('docs/chatbot/rag-evaluation/golden-v2.jsonl'));
        $eligibleDocuments = iterator_to_array(app(PublicKnowledgeDocumentBuilder::class)->iterateEligibleDocuments(), false);
        $baseline['revision'] = 'test-only-reviewed-baseline-shape';
        $baseline['schema_revision'] = 'crm-mk-immo-golden-v2';
        $baseline['dataset_sha256'] = hash('sha256', $datasetJsonl);
        $baseline['fixture_sha256'] = hash('sha256', $fixtureJson);
        $baseline['dataset_revision'] = $baseline['dataset_sha256'];
        $baseline['sqlite_public_document_snapshot_sha256'] = hash('sha256', json_encode($eligibleDocuments, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $fixture = json_decode($fixtureJson, true, flags: JSON_THROW_ON_ERROR);
        $baseline['sqlite_fixture_revision'] = $fixture['sqlite_fixture_revision'];
        $baseline['rag_fixture_revision'] = $fixture['rag_fixture_revision'];
        $baseline['top_k'] = 5;
        $baseline['case_ids'] = array_keys($baseline['cases']);
        $temporaryBaseline = sys_get_temp_dir().DIRECTORY_SEPARATOR.'golden-invalid-comparison-'.bin2hex(random_bytes(6)).'.json';
        $baseline['dataset_sha256'] = str_repeat('0', 64);
        file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
        config()->set('chatbot-rag.evaluation.baseline_path', $temporaryBaseline);

        try {
            $exitCode = Artisan::call('chatbot:rag:evaluate', [
                '--dataset' => 'golden-v2', '--top-k' => '5', '--json' => true, '--output' => 'golden-stale-dataset-test.json',
            ]);
            $this->assertSame(1, $exitCode);
            $report = json_decode(Storage::disk('local')->get('chatbot-rag-evaluations/golden-stale-dataset-test.json'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('STALE_BASELINE', $report['baseline']['status']);

            $baseline['dataset_sha256'] = hash('sha256', $datasetJsonl);
            $baseline['dataset_revision'] = $baseline['dataset_sha256'];
            $baseline['fixture_sha256'] = str_repeat('0', 64);
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $exitCode = Artisan::call('chatbot:rag:evaluate', [
                '--dataset' => 'golden-v2', '--top-k' => '5', '--json' => true, '--output' => 'golden-stale-fixture-test.json',
            ]);
            $this->assertSame(1, $exitCode);
            $report = json_decode(Storage::disk('local')->get('chatbot-rag-evaluations/golden-stale-fixture-test.json'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('STALE_BASELINE', $report['baseline']['status']);

            $baseline['fixture_sha256'] = hash('sha256', $fixtureJson);
            $baseline['top_k'] = 4;
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $exitCode = Artisan::call('chatbot:rag:evaluate', [
                '--dataset' => 'golden-v2',
                '--top-k' => '5',
                '--json' => true,
                '--output' => 'golden-invalid-comparison-test.json',
            ]);
            $this->assertSame(1, $exitCode);
            $report = json_decode(Storage::disk('local')->get('chatbot-rag-evaluations/golden-invalid-comparison-test.json'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('INVALID_COMPARISON', $report['baseline']['status']);
            $this->assertSame('INVALID_COMPARISON', $report['baseline']['acceptance']);
            $this->assertArrayNotHasKey('passed', $report['baseline']);

            $baseline['top_k'] = 5;
            $baseline['case_ids'] = array_slice($baseline['case_ids'], 1);
            file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
            $exitCode = Artisan::call('chatbot:rag:evaluate', [
                '--dataset' => 'golden-v2',
                '--top-k' => '5',
                '--json' => true,
                '--output' => 'golden-case-id-mismatch-test.json',
            ]);
            $this->assertSame(1, $exitCode);
            $report = json_decode(Storage::disk('local')->get('chatbot-rag-evaluations/golden-case-id-mismatch-test.json'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('INVALID_COMPARISON', $report['baseline']['status']);
        } finally {
            @unlink($temporaryBaseline);
        }
    }
}
