<?php

namespace Tests\Feature\Chatbot;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class ChatbotRagEvaluateTest extends TestCase
{
    public function test_rejects_a_missing_query_vector_instead_of_treating_it_as_an_empty_search(): void
    {
        $input = $this->validInput();
        array_shift($input['vectors']);

        $this->runInput($input, 'missing-query.json', 'Missing query vectors for: fr-project-name.');
    }

    public function test_rejects_a_missing_document_vector(): void
    {
        $input = $this->validInput();
        array_pop($input['vectors'][0]['documents']);

        $this->runInput($input, 'missing-document.json', 'Missing document vectors for fr-project-name: property:1.');
    }

    public function test_rejects_unknown_and_duplicate_document_ids(): void
    {
        $unknown = $this->validInput();
        $unknown['vectors'][0]['documents'][0]['document_id'] = 'property:unknown';
        $this->runInput($unknown, 'unknown-document.json', 'Unknown document ID');

        $duplicate = $this->validInput();
        $duplicate['vectors'][0]['documents'][1]['document_id'] = $duplicate['vectors'][0]['documents'][0]['document_id'];
        $this->runInput($duplicate, 'duplicate-document.json', 'Duplicate document vector');
    }

    public function test_rejects_duplicate_question_records_and_sql_routed_vectors(): void
    {
        $duplicate = $this->validInput();
        $duplicate['vectors'][] = $duplicate['vectors'][0];
        $this->runInput($duplicate, 'duplicate-question.json', 'Duplicate vector record');

        $sql = $this->validInput();
        $sql['vectors'][] = [
            'question_id' => 'fr-unknown-price',
            'query' => [1, 0, 0],
            'documents' => $sql['vectors'][0]['documents'],
        ];
        $this->runInput($sql, 'sql-question-vector.json', 'unknown or SQL-routed question');
    }

    public function test_rejects_wrong_dimension_empty_zero_and_non_numeric_vectors(): void
    {
        $wrongDimension = $this->validInput();
        $wrongDimension['vectors'][0]['query'] = [1, 0];
        $this->runInput($wrongDimension, 'wrong-dimension.json', 'must match dimension');

        $empty = $this->validInput();
        $empty['vectors'][0]['query'] = [];
        $this->runInput($empty, 'empty-vector.json', 'must match dimension');

        $zero = $this->validInput();
        $zero['vectors'][0]['query'] = [0, 0, 0];
        $this->runInput($zero, 'zero-vector.json', 'Zero vectors');

        $nonNumeric = $this->validInput();
        $nonNumeric['vectors'][0]['query'][0] = 'one';
        $this->runInput($nonNumeric, 'non-numeric-vector.json', 'invalid value');
    }

    public function test_rejects_malformed_json_and_missing_model(): void
    {
        $this->runRaw('{invalid json', 'malformed.json', 'Evaluation input is invalid');

        $input = $this->validInput();
        unset($input['model']);
        $this->runInput($input, 'missing-model.json', 'nonempty model');

        $input = $this->validInput();
        unset($input['input_format']);
        $this->runInput($input, 'missing-input-format.json', 'input format');
    }

    public function test_accepts_exact_v2_input_format_and_rejects_a_mismatch(): void
    {
        Storage::fake('local');
        $valid = $this->validInput('dataset-v2.json');
        $this->runInput($valid, 'valid-v2-input-format.json', 'Offline evaluation report saved', 0, 'dataset-v2.json');

        $invalid = $this->validInput('dataset-v2.json');
        $invalid['input_format'] .= ' extra';
        $this->runInput($invalid, 'invalid-v2-input-format.json', 'must exactly match', 1, 'dataset-v2.json');
    }

    public function test_rejects_invalid_output_paths(): void
    {
        $this->runInput($this->validInput(), '../escape.json', 'simple .json filename');
    }

    public function test_preserves_the_original_v1_dataset_fingerprint(): void
    {
        $datasetPath = base_path('docs/chatbot/rag-evaluation/dataset-v1.json');

        $this->assertSame(
            'f972d3a046dba959cddd7100f110f5e5ab98438ead8507bb5c34bbca8c5b4c30',
            hash_file('sha256', $datasetPath),
        );
    }

    public function test_v2_has_builder_v2_documents_multilingual_phase_qrels_and_valid_negative_routes(): void
    {
        $dataset = json_decode(File::get(base_path('docs/chatbot/rag-evaluation/dataset-v2.json')), true, flags: JSON_THROW_ON_ERROR);
        $documentIds = array_column($dataset['documents'], 'document_id');
        $phaseQuestions = array_values(array_filter($dataset['questions'], fn (array $question): bool => $question['expected_search_type'] === 'phase' && $question['retrieval_mode'] === 'semantic'));
        $phaseLanguages = array_values(array_unique(array_column($phaseQuestions, 'language')));
        sort($phaseLanguages);

        $this->assertSame('public-rag-golden-v2', $dataset['dataset_version']);
        $this->assertSame('synthetic_fixture_from_existing_public-builder_test_values', $dataset['corpus_kind']);
        $this->assertSame(['project:1', 'phase:1', 'property:1'], $documentIds);
        $this->assertCount(16, $dataset['questions']);
        $this->assertCount(3, $phaseQuestions);
        $this->assertSame(['ar', 'en', 'fr'], $phaseLanguages);

        foreach ($dataset['documents'] as $document) {
            $this->assertSame(2, $document['document_version']);
            $this->assertSame($document['document_id'], $document['document_key']);
            $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $document['content_hash']);
        }
        foreach ($phaseQuestions as $question) {
            $this->assertSame(['phase:1'], $question['relevant_document_ids']);
        }

        $abstentions = array_values(array_filter($dataset['questions'], fn (array $question): bool => $question['retrieval_mode'] === 'abstain'));
        $sqlQuestions = array_values(array_filter($dataset['questions'], fn (array $question): bool => $question['retrieval_mode'] === 'sql'));
        $this->assertCount(3, $abstentions);
        $this->assertCount(3, $sqlQuestions);
        $this->assertSame([[], [], []], array_column($abstentions, 'relevant_document_ids'));
        $this->assertSame([[], [], []], array_column($sqlQuestions, 'relevant_document_ids'));
        $this->assertTrue(collect($sqlQuestions)->every(fn (array $question): bool => $question['expected_search_type'] === 'sql'));
        $this->assertSame(['property:1'], collect($dataset['questions'])->firstWhere('id', 'fr-project-and-property')['relevant_document_ids']);
    }

    public function test_evaluates_v2_independently_and_reports_exact_dataset_identity(): void
    {
        Storage::fake('local');
        $datasetPath = base_path('docs/chatbot/rag-evaluation/dataset-v2.json');
        $dataset = json_decode(File::get($datasetPath), true, flags: JSON_THROW_ON_ERROR);
        $input = $this->validInput('dataset-v2.json');

        $this->runInput($input, 'v2-report.json', 'Offline evaluation report saved', 0, 'dataset-v2.json');

        $report = json_decode(Storage::disk('local')->get('chatbot-rag-evaluations/v2-report.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('dataset-v2.json', $report['dataset_filename']);
        $this->assertSame($dataset['dataset_version'], $report['dataset_version']);
        $this->assertSame(hash_file('sha256', $datasetPath), $report['dataset_sha256']);
        $this->assertSame(16, $report['question_count']);
        $this->assertSame(13, $report['retrieval_question_count']);
        $this->assertSame(3, $report['sql_routed_question_count']);
        $this->assertSame([], array_intersect($report['sql_routed_question_ids'], array_keys($report['results'])));
        $this->assertSame(10, $report['positive_question_count']);
        $this->assertSame(3, $report['negative_question_count']);
    }

    public function test_rejects_dataset_paths_unknown_files_and_invalid_dataset_structures(): void
    {
        $input = $this->validInput();
        $this->runInput($input, 'outside-dataset.json', 'versioned JSON filename', 1, '../dataset-v2.json');
        $this->runInput($input, 'unknown-dataset.json', 'does not exist inside the approved dataset directory', 1, 'dataset-v99.json');

        $invalidPath = base_path('docs/chatbot/rag-evaluation/dataset-v3.json');
        File::put($invalidPath, json_encode(['unexpected' => true], JSON_THROW_ON_ERROR));
        try {
            $this->runInput($input, 'malformed-dataset.json', 'missing or unsupported top-level fields', 1, 'dataset-v3.json');
        } finally {
            File::delete($invalidPath);
        }
    }

    public function test_accepts_builder_nullable_fields_and_empty_metadata_but_rejects_nonempty_lists(): void
    {
        $datasetPath = base_path('docs/chatbot/rag-evaluation/dataset-v3.json');
        $this->assertFileDoesNotExist($datasetPath);
        $dataset = $this->versionThreeDataset();
        $phaseDocument = &$dataset['documents'][1];
        $phaseDocument['source_reference'] = null;
        $phaseDocument['title'] = null;
        $phaseDocument['metadata'] = [];
        $this->refreshDocumentHash($phaseDocument);

        Storage::fake('local');

        try {
            File::put($datasetPath, json_encode($dataset, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR));
            $this->runInput($this->validInput('dataset-v3.json'), 'empty-metadata.json', 'Offline evaluation report saved', 0, 'dataset-v3.json');

            $dataset['documents'][1]['metadata'] = ['numeric list item'];
            $this->refreshDocumentHash($dataset['documents'][1]);
            File::put($datasetPath, json_encode($dataset, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR));
            $this->runInput($this->validInput('dataset-v3.json'), 'list-metadata.json', 'does not match the declared builder format', 1, 'dataset-v3.json');
        } finally {
            File::delete($datasetPath);
        }
    }

    public function test_rejects_source_ids_outside_the_php_integer_range(): void
    {
        $datasetPath = base_path('docs/chatbot/rag-evaluation/dataset-v3.json');
        $this->assertFileDoesNotExist($datasetPath);
        $dataset = $this->versionThreeDataset();
        $documentId = 'project:'.((string) PHP_INT_MAX).'0';
        $dataset['documents'][0]['document_id'] = $documentId;
        $dataset['documents'][0]['document_key'] = $documentId;
        $dataset['documents'][0]['source_id'] = substr($documentId, strlen('project:'));

        try {
            File::put($datasetPath, json_encode($dataset, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR));
            $this->runInput($this->validInput('dataset-v3.json'), 'overflow-source-id.json', 'exceeds the supported PHP integer range', 1, 'dataset-v3.json');
        } finally {
            File::delete($datasetPath);
        }
    }

    public function test_does_not_replace_an_existing_report(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('chatbot-rag-evaluations/preserved.json', 'keep this report');

        $this->runInput($this->validInput(), 'preserved.json', 'already exists');

        $this->assertSame('keep this report', Storage::disk('local')->get('chatbot-rag-evaluations/preserved.json'));
    }

    public function test_reports_a_failed_save(): void
    {
        Log::spy();
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rag-evaluation-output-'.bin2hex(random_bytes(6));
        mkdir($directory);
        $disk = Mockery::mock(Filesystem::class);
        $disk->shouldReceive('makeDirectory')->once()->with('chatbot-rag-evaluations');
        $disk->shouldReceive('exists')->once()->with('chatbot-rag-evaluations/fail-save.json')->andReturn(false);
        $disk->shouldReceive('path')->once()->with('chatbot-rag-evaluations/fail-save.json')->andReturn($directory);
        Storage::shouldReceive('disk')->once()->with('local')->andReturn($disk);

        try {
            $this->runInput($this->validInput(), 'fail-save.json', 'Evaluation failed. Check the application log for details.');
            Log::shouldHaveReceived('error')->once();
        } finally {
            rmdir($directory);
        }
    }

    public function test_saves_a_report_and_verifies_its_integrity_hashes(): void
    {
        Storage::fake('local');
        $dataset = json_decode(File::get(base_path('docs/chatbot/rag-evaluation/dataset-v1.json')), true, flags: JSON_THROW_ON_ERROR);
        $input = $this->validInput();
        $abstentionId = collect($dataset['questions'])->firstWhere('retrieval_mode', 'abstain')['id'];
        foreach ($input['vectors'] as &$row) {
            if ($row['question_id'] === $abstentionId) {
                foreach ($row['documents'] as &$document) {
                    $document['vector'] = [0, 1, 0];
                }
                unset($document);
            }
        }
        unset($row);
        $inputJson = json_encode($input, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $this->runRaw($inputJson, 'integrity.json', 'Offline evaluation report saved', 0);

        $report = json_decode(Storage::disk('local')->get('chatbot-rag-evaluations/integrity.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(hash_file('sha256', base_path('docs/chatbot/rag-evaluation/dataset-v1.json')), $report['dataset_sha256']);
        $this->assertSame('dataset-v1.json', $report['dataset_filename']);
        $this->assertSame($dataset['dataset_version'], $report['dataset_version']);
        $this->assertSame(hash('sha256', json_encode($dataset['documents'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR)), $report['corpus_sha256']);
        $this->assertSame(hash('sha256', $inputJson), $report['vector_input_sha256']);
        $this->assertSame('simulated-model-v1', $report['embedding_model']);
        $this->assertSame(3, $report['embedding_dimension']);
        $this->assertSame($dataset['embedding_input_format'], $report['input_format']);
        $this->assertSame(3, $report['sql_routed_question_count']);
        $this->assertSame(10, $report['positive_question_count']);
        $this->assertSame(3, $report['negative_question_count']);
        $this->assertSame([], $report['missing_query_vector_question_ids']);
        $this->assertSame([], $report['missing_document_vector_ids']);
        $this->assertSame(1, $report['empty_search_result_count']);
        $this->assertSame([$abstentionId], $report['empty_search_result_question_ids']);
        $this->assertSame(['status' => 'unknown', 'amount' => null, 'currency' => null], $report['actual_cost']);
    }

    private function versionThreeDataset(): array
    {
        $dataset = json_decode(File::get(base_path('docs/chatbot/rag-evaluation/dataset-v2.json')), true, flags: JSON_THROW_ON_ERROR);
        $dataset['dataset_version'] = 'public-rag-golden-v3';

        foreach ($dataset['documents'] as &$document) {
            $document['document_version'] = 3;
            $this->refreshDocumentHash($document);
        }
        unset($document);

        return $dataset;
    }

    private function refreshDocumentHash(array &$document): void
    {
        $hashPayload = json_encode([
            'document_version' => $document['document_version'],
            'document_type' => $document['document_type'],
            'content' => $document['content'],
            'metadata' => $document['metadata'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);

        $document['content_hash'] = hash('sha256', $hashPayload);
    }

    private function runInput(array $input, string $outputName, string $expectedText, int $exitCode = 1, ?string $datasetFilename = null): void
    {
        $this->runRaw(json_encode($input, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $outputName, $expectedText, $exitCode, $datasetFilename);
    }

    private function runRaw(string $json, string $outputName, string $expectedText, int $exitCode = 1, ?string $datasetFilename = null): void
    {
        $path = tempnam(sys_get_temp_dir(), 'rag-evaluation-');
        file_put_contents($path, $json);

        try {
            $options = ['--vectors' => $path, '--output' => $outputName];
            if ($datasetFilename !== null) {
                $options['--dataset'] = $datasetFilename;
            }
            $this->artisan('chatbot:rag:evaluate', $options)
                ->expectsOutputToContain($expectedText)
                ->assertExitCode($exitCode);
        } finally {
            unlink($path);
        }
    }

    private function validInput(string $datasetFilename = 'dataset-v1.json'): array
    {
        $dataset = json_decode(File::get(base_path('docs/chatbot/rag-evaluation/'.$datasetFilename)), true, flags: JSON_THROW_ON_ERROR);
        $vectors = [];
        foreach ($dataset['questions'] as $question) {
            if ($question['retrieval_mode'] === 'sql') {
                continue;
            }
            $documents = [];
            foreach ($dataset['documents'] as $document) {
                $documents[] = ['document_id' => $document['document_id'], 'vector' => [1, 0, 0]];
            }
            $vectors[] = ['question_id' => $question['id'], 'query' => [1, 0, 0], 'documents' => $documents];
        }

        return [
            'model' => 'simulated-model-v1',
            'dimension' => 3,
            'input_format' => $dataset['embedding_input_format'],
            'minimum_similarity' => 0.72,
            'usage_metadata' => null,
            'vectors' => $vectors,
        ];
    }
}
