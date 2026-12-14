<?php

namespace Tests\Feature\Chatbot;

use App\Models\PropertyAttribute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GoldenDatasetCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_jsonl_golden_command_runs_offline_against_sqlite_and_writes_a_versioned_report(): void
    {
        Storage::fake('local');
        $attribute = PropertyAttribute::create([
            'column_key' => 'heating_type',
            'column_name' => 'Heating type',
            'aliases' => [],
            'data_type' => 'select',
            'is_active' => true,
            'is_public' => true,
            'is_filterable' => true,
            'is_chatbot_visible' => true,
            'is_semantic' => true,
            'status' => 'approved',
        ]);
        $attribute->options()->createMany([
            ['option_value' => 'solar', 'option_label' => 'Solar', 'is_active' => true],
            ['option_value' => 'wood', 'option_label' => 'Wood', 'is_active' => true],
        ]);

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
        $this->assertSame('compared', $report['baseline']['status']);
        $this->assertTrue($report['baseline']['passed']);
        $this->assertSame([], $report['baseline']['regressed_case_ids']);
        $this->assertSame(23, $report['case_count']);
        $this->assertArrayHasKey('recall_at_k', $report['metrics']);
        $this->assertArrayHasKey('exact_sql_property_reference_accuracy', $report['metrics']);
        $this->assertNotEmpty($report['dataset_revision']);
        $this->assertNotEmpty($report['sqlite_fixture_revision']);
        $this->assertNotEmpty($report['rag_fixture_revision']);
    }
}
