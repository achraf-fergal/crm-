<?php

namespace Tests\Feature\Chatbot;

use App\Models\PropertyAttributeValue;
use App\Services\Chatbot\PublicKnowledgeDocumentBuilder;
use App\Services\Chatbot\PublicPropertySearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\GoldenDatasetSqliteFixture;
use Tests\TestCase;

class GoldenDatasetCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_jsonl_golden_command_runs_offline_against_sqlite_and_writes_a_versioned_report(): void
    {
        Storage::fake('local');
        $seeded = GoldenDatasetSqliteFixture::seed();
        $this->assertSame(true, $seeded['properties'][101]->dynamic_fields['Balcon']);
        $propertySearch = app(PublicPropertySearchService::class);
        $privateQueryResults = $propertySearch->search(['reference' => 'GD-PROP-101']);
        $this->assertSame(['GD-PROP-101'], array_column($privateQueryResults, 'reference'));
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
            '--dataset' => 'golden-v1',
            '--top-k' => '5',
            '--json' => true,
            '--output' => 'golden-command-test.json',
        ]);
        $this->assertSame(0, $exitCode, Artisan::output());

        $path = 'chatbot-rag-evaluations/golden-command-test.json';
        Storage::disk('local')->assertExists($path);
        $report = json_decode(Storage::disk('local')->get($path), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('crm-mk-immo-rag-evaluation-v1', $report['report_schema_version']);
        $this->assertSame('golden-v1', $report['dataset']);
        $this->assertSame(5, $report['k']);
        $this->assertSame('COMPARED', $report['baseline']['status']);
        $this->assertSame('COMPARED', $report['baseline']['acceptance']);
        $this->assertTrue($report['baseline']['passed']);
        $this->assertSame([], $report['baseline']['regressed_case_ids']);
        $this->assertSame([], $report['baseline']['regressed_metrics']);
        $this->assertFileExists(base_path('docs/chatbot/rag-evaluation/baseline-golden-v1-bootstrap-archive.json'));
        $this->assertSame(25, $report['case_count']);
        $this->assertArrayHasKey('recall_at_k', $report['metrics']);
        $this->assertArrayHasKey('exact_sql_property_reference_accuracy', $report['metrics']);
        $this->assertNotEmpty($report['dataset_revision']);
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
        $this->assertFalse($report['cases']['project-empty-fr-001']['sql_has_results']);
        $this->assertTrue($report['cases']['phase-en-001']['sql_has_results']);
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
        $this->assertEqualsWithDelta(2 / 3, $report['metrics']['recall_at_k'], 1.0e-9);
        $this->assertEqualsWithDelta(0.2, $report['metrics']['precision_at_k'], 1.0e-9);
        $this->assertEqualsWithDelta(2 / 3, $report['metrics']['hit_rate_at_k'], 1.0e-9);
        $this->assertEqualsWithDelta(2 / 3, $report['metrics']['mrr'], 1.0e-9);
        $this->assertEqualsWithDelta(2 / 3, $report['metrics']['ndcg_at_k'], 1.0e-9);
        $this->assertSame(hash('sha256', file_get_contents(base_path('docs/chatbot/rag-evaluation/golden-v1.jsonl'))), $report['dataset_revision']);
        $this->assertSame(hash('sha256', file_get_contents(base_path('docs/chatbot/rag-evaluation/golden-v1-fixture.json'))), $report['fixture_sha256']);
        $eligibleDocuments = iterator_to_array(app(PublicKnowledgeDocumentBuilder::class)->iterateEligibleDocuments(), false);
        $this->assertSame(
            hash('sha256', json_encode($eligibleDocuments, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)),
            $report['sqlite_public_document_snapshot_sha256'],
        );
        $this->assertTrue($report['actual_chatbot_response_evaluation'] === false);
        $this->assertContains('user_question', $report['metadata_only_fields']);
    }

    public function test_unreviewed_baseline_is_reported_as_no_baseline(): void
    {
        Storage::fake('local');
        GoldenDatasetSqliteFixture::seed();
        $temporaryBaseline = sys_get_temp_dir().DIRECTORY_SEPARATOR.'golden-unreviewed-'.bin2hex(random_bytes(6)).'.json';
        config()->set('chatbot-rag.evaluation.baseline_path', $temporaryBaseline);

        try {
            $exitCode = Artisan::call('chatbot:rag:evaluate', [
                '--dataset' => 'golden-v1',
                '--top-k' => '5',
                '--json' => true,
                '--output' => 'golden-missing-baseline-test.json',
            ]);
            $this->assertSame(0, $exitCode, Artisan::output());
            $report = json_decode(Storage::disk('local')->get('chatbot-rag-evaluations/golden-missing-baseline-test.json'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('NO_BASELINE', $report['baseline']['status']);
            $this->assertSame('NO_BASELINE', $report['baseline']['acceptance']);
            $this->assertArrayNotHasKey('passed', $report['baseline']);

            file_put_contents($temporaryBaseline, json_encode([
                'revision' => 'unreviewed',
                'reviewed' => false,
                'review' => 'Not reviewed.',
            ], JSON_THROW_ON_ERROR));
            $exitCode = Artisan::call('chatbot:rag:evaluate', [
                '--dataset' => 'golden-v1',
                '--top-k' => '5',
                '--json' => true,
                '--output' => 'golden-unreviewed-test.json',
            ]);
            $this->assertSame(0, $exitCode, Artisan::output());
            $report = json_decode(Storage::disk('local')->get('chatbot-rag-evaluations/golden-unreviewed-test.json'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('NO_BASELINE', $report['baseline']['status']);
            $this->assertArrayNotHasKey('passed', $report['baseline']);
        } finally {
            @unlink($temporaryBaseline);
        }
    }

    public function test_regression_gate_reports_exact_cases_and_fails_the_command(): void
    {
        Storage::fake('local');
        GoldenDatasetSqliteFixture::seed();
        $baseline = json_decode(file_get_contents(base_path('docs/chatbot/rag-evaluation/baseline-golden-v1-reviewed.json')), true, flags: JSON_THROW_ON_ERROR);
        $baseline['revision'] = 'temporary-regression-gate-test';
        $baseline['metrics']['recall_at_k'] = 1.0;
        $baseline['cases']['conflict-ar-001']['recall_at_k'] = 1.0;
        $temporaryBaseline = sys_get_temp_dir().DIRECTORY_SEPARATOR.'golden-regression-'.bin2hex(random_bytes(6)).'.json';
        file_put_contents($temporaryBaseline, json_encode($baseline, JSON_THROW_ON_ERROR));
        config()->set('chatbot-rag.evaluation.baseline_path', $temporaryBaseline);

        try {
            $exitCode = Artisan::call('chatbot:rag:evaluate', [
                '--dataset' => 'golden-v1',
                '--top-k' => '5',
                '--json' => true,
                '--output' => 'golden-regression-test.json',
            ]);
            $this->assertSame(1, $exitCode);
            $report = json_decode(Storage::disk('local')->get('chatbot-rag-evaluations/golden-regression-test.json'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame(['conflict-ar-001'], $report['baseline']['regressed_case_ids']);
            $this->assertSame(['recall_at_k'], $report['baseline']['regressed_metrics']);
            $this->assertFalse($report['baseline']['passed']);
        } finally {
            @unlink($temporaryBaseline);
        }
    }
}
