<?php

namespace Tests\Feature\Chatbot;

use App\Jobs\DeactivateRagDocuments;
use App\Jobs\RefreshPropertyRagDocument;
use App\Jobs\RefreshRagDocument;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\Rag\PublicKnowledgeDocument;
use App\Models\Rag\PublicKnowledgeEmbedding;
use App\Models\Rag\RagEmbeddingProfile;
use App\Services\Chatbot\PublicKnowledgeDocumentBuilder;
use App\Services\Chatbot\Rag\GeminiEmbedding2InputFormatter;
use App\Services\Chatbot\Rag\GeminiEmbeddingClient;
use App\Services\Chatbot\Rag\RagDocumentService;
use App\Services\Chatbot\Rag\RagEmbeddingProfileService;
use App\Services\Chatbot\Rag\RagEmbeddingService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class RagInfrastructureTest extends TestCase
{
    use RefreshDatabase;

    private PropertyStatus $available;

    protected function setUp(): void
    {
        parent::setUp();
        config(['chatbot-rag.connection' => 'sqlite']);
        $this->createRagTestTables();
        $this->available = PropertyStatus::factory()->available()->create();
    }

    public function test_gemini_embedding_profile_is_created_idempotently_and_validated_locally(): void
    {
        $service = app(RagEmbeddingProfileService::class);
        $profile = $service->createCandidateProfile();

        $this->assertSame('gemini', $profile->provider);
        $this->assertSame('gemini-embedding-2', $profile->model);
        $this->assertSame(1536, $profile->dimensions);
        $this->assertSame('cosine', $profile->distance_metric);
        $this->assertSame('pending_validation', $profile->status);
        $this->assertSame($profile->profile_key, $service->createCandidateProfile()->profile_key);
        $this->assertSame(1, RagEmbeddingProfile::query()->count());

        $invalid = config('chatbot-rag.gemini_embedding_2');
        $invalid['dimensions'] = 3073;
        $this->expectException(InvalidArgumentException::class);
        $service->validateConfiguration($invalid);
    }

    public function test_unsupported_distance_metric_is_rejected(): void
    {
        $configuration = config('chatbot-rag.gemini_embedding_2');
        $configuration['distance_metric'] = 'cosine_distance';

        $this->expectException(InvalidArgumentException::class);
        app(RagEmbeddingProfileService::class)->validateConfiguration($configuration);
    }

    public function test_input_formatter_uses_stable_versioned_gemini_templates(): void
    {
        $formatter = app(GeminiEmbedding2InputFormatter::class);

        $frenchQuery = "maisons \u{00E0} Rabat";
        $arabicQuery = "\u{0645}\u{0646}\u{0627}\u{0632}\u{0644} \u{0645}\u{062A}\u{0627}\u{062D}\u{0629} \u{0641}\u{064A} \u{0627}\u{0644}\u{0631}\u{0628}\u{0627}\u{0637}";
        $this->assertTrue(mb_check_encoding($frenchQuery, 'UTF-8'));
        $this->assertTrue(mb_check_encoding($arabicQuery, 'UTF-8'));
        $this->assertSame('task: search result | query: '.$frenchQuery, $formatter->formatQuery($frenchQuery));
        $this->assertSame('task: search result | query: '.$arabicQuery, $formatter->formatQuery($arabicQuery));
        $this->assertSame('title: Projet public | text: Description publique', $formatter->formatDocument('Projet public', 'Description publique'));
        $this->assertSame('title: none | text: Description', $formatter->formatDocument(null, 'Description'));
        $this->expectException(InvalidArgumentException::class);
        $formatter->formatQuery('query', 'dataset-v2');
    }

    public function test_gemini_validation_activates_profile_only_after_valid_mocked_vectors(): void
    {
        $this->mock(GeminiEmbeddingClient::class)
            ->shouldReceive('generate')
            ->once()
            ->with(\Mockery::on(fn (array $inputs): bool => count($inputs) === 2), 1536, 'gemini-embedding-2')
            ->andReturn(array_fill(0, 2, array_fill(0, 1536, 0.125)));

        $this->artisan('chatbot:rag:validate-profile')->assertSuccessful();
        $this->assertSame('active', RagEmbeddingProfile::query()->sole()->status);
    }

    public function test_failed_gemini_validation_leaves_profile_pending(): void
    {
        $this->mock(GeminiEmbeddingClient::class)
            ->shouldReceive('generate')
            ->once()
            ->andReturn([array_fill(0, 1536, 0.125)]);

        $this->artisan('chatbot:rag:validate-profile')->assertFailed();
        $this->assertSame('pending_validation', RagEmbeddingProfile::query()->sole()->status);
    }

    public function test_document_key_is_unique_and_upsert_is_idempotent(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        $service = app(RagDocumentService::class);
        $key = 'property:'.$property->id;

        $first = $service->upsertCurrentCandidate($key, $profile->profile_key);
        $second = $service->upsertCurrentCandidate($key, $profile->profile_key);

        $this->assertSame($key, $first->document_key);
        $this->assertSame($key, $second->document_key);
        $this->assertSame('pending', $second->index_status);
        $this->assertSame(1, PublicKnowledgeDocument::query()->where('document_key', $key)->count());
        $this->assertSame(1, PublicKnowledgeEmbedding::query()->where('document_key', $key)->count());

        $this->expectException(QueryException::class);
        DB::table('public_knowledge_documents')->insert($first->getAttributes());
    }

    public function test_profile_settings_are_immutable_after_activation_and_can_only_be_deactivated(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $profile->dimensions = 768;

        try {
            $profile->save();
            $this->fail('An active profile must not accept changed dimensions.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('cannot be changed', $exception->getMessage());
        }

        $profile->refresh()->update(['status' => 'inactive']);
        $this->assertSame('inactive', $profile->refresh()->status);
        $this->expectException(\LogicException::class);
        $profile->update(['status' => 'active']);
    }

    public function test_embedding_is_rejected_if_the_sqlite_source_changes_during_provider_work(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        $document = app(RagDocumentService::class)->upsertCurrentCandidate('property:'.$property->id, $profile->profile_key);
        $property->update(['description' => 'Changed after the embedding request began.']);

        $this->expectException(InvalidArgumentException::class);
        app(RagEmbeddingService::class)->storeGeneratedEmbedding(
            $document->document_key,
            $profile->profile_key,
            $document->embedding_input_hash,
            array_fill(0, $profile->dimensions, 0.125),
        );
    }

    public function test_sync_command_is_idempotent_and_processes_bounded_diverse_documents(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $this->publicProperty();

        Artisan::call('chatbot:rag:sync', ['--limit' => 3, '--chunk' => 1]);
        $this->assertSame(3, PublicKnowledgeDocument::query()->count());
        $this->assertSame(['phase', 'project', 'property'], PublicKnowledgeDocument::query()->orderBy('document_type')->pluck('document_type')->all());

        Artisan::call('chatbot:rag:sync', ['--limit' => 3, '--chunk' => 1]);
        $this->assertSame(3, PublicKnowledgeDocument::query()->count());
        $this->assertSame(3, PublicKnowledgeEmbedding::query()->count());
    }

    public function test_indexed_vector_stays_indexed_when_unchanged_document_is_synced_again(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $this->publicProperty();
        Artisan::call('chatbot:rag:sync', ['--limit' => 3]);
        $document = PublicKnowledgeDocument::query()->where('document_type', 'project')->firstOrFail();
        $vector = array_fill(0, $profile->dimensions, 0.125);
        app(RagEmbeddingService::class)->storeGeneratedEmbedding(
            $document->document_key,
            $profile->profile_key,
            $document->embedding_input_hash,
            $vector,
        );

        Artisan::call('chatbot:rag:sync', ['--limit' => 3]);

        $this->assertSame('indexed', $document->refresh()->index_status);
        $this->assertSame('indexed', $document->embeddings()->sole()->status);
        $this->assertSame('['.implode(',', array_fill(0, $profile->dimensions, '0.125')).']', $document->embeddings()->sole()->embedding);
    }

    public function test_sync_revalidates_sqlite_source_before_persisting_candidate_snapshot(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        $realBuilder = app(PublicKnowledgeDocumentBuilder::class);
        $key = 'property:'.$property->id;
        $staleCandidate = $realBuilder->buildForCandidate($key);
        $property->update(['description' => 'New source text before persistence.']);
        $currentCandidate = $realBuilder->buildForCandidate($key);
        $builder = \Mockery::mock(PublicKnowledgeDocumentBuilder::class);
        $builder->shouldReceive('buildForCandidate')
            ->times(3)
            ->with($key)
            ->andReturn($staleCandidate, $currentCandidate, $currentCandidate);

        $document = (new RagDocumentService($builder, app(GeminiEmbedding2InputFormatter::class)))
            ->upsertCurrentCandidate($key, $profile->profile_key);

        $this->assertNotNull($document);
        $this->assertSame($currentCandidate['content'], $document->content);
        $this->assertSame($currentCandidate['content_hash'], $document->content_hash);
        $this->assertNotSame($staleCandidate['content_hash'], $document->content_hash);
        $this->assertSame('pending', $document->index_status);
    }

    public function test_sync_rejects_zero_limit_without_full_scan_and_accepts_only_valid_full_scan_combinations(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $this->publicProperty();

        $this->artisan('chatbot:rag:sync', ['--limit' => 0])->assertExitCode(2);
        $this->artisan('chatbot:rag:sync', ['--limit' => 0, '--allow-empty-full-scan' => true])->assertExitCode(2);
        $this->artisan('chatbot:rag:sync', ['--limit' => 1])->assertSuccessful();
        $this->artisan('chatbot:rag:sync', ['--limit' => 1, '--full-scan' => true])->assertExitCode(2);
        $this->artisan('chatbot:rag:sync', ['--limit' => 0, '--full-scan' => true, '--dry-run' => true])->assertSuccessful();
    }

    public function test_sync_resets_an_indexed_document_after_its_eligible_description_changes(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        $document = app(RagDocumentService::class)->upsertCurrentCandidate('property:'.$property->id, $profile->profile_key);
        $embeddingService = app(RagEmbeddingService::class);
        $embeddingService->storeGeneratedEmbedding(
            $document->document_key,
            $profile->profile_key,
            $document->embedding_input_hash,
            array_fill(0, $profile->dimensions, 0.125),
        );
        $originalContentHash = $document->content_hash;
        $originalInputHash = $document->embedding_input_hash;

        $property->update(['description' => 'Updated public description for embedding refresh.']);
        Artisan::call('chatbot:rag:sync', ['--limit' => 3, '--chunk' => 1]);

        $document->refresh();
        $embedding = $document->embeddings()->firstOrFail();
        $this->assertNotSame($originalContentHash, $document->content_hash);
        $this->assertNotSame($originalInputHash, $document->embedding_input_hash);
        $this->assertSame('pending', $document->index_status);
        $this->assertSame('pending', $embedding->status);
        $this->assertNull($embedding->embedding);
    }

    public function test_lifecycle_job_keeps_an_indexed_embedding_when_the_document_hash_is_unchanged(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        $document = app(RagDocumentService::class)->upsertCurrentCandidate('property:'.$property->id, $profile->profile_key);
        app(RagEmbeddingService::class)->storeGeneratedEmbedding(
            $document->document_key,
            $profile->profile_key,
            $document->embedding_input_hash,
            array_fill(0, $profile->dimensions, 0.125),
        );

        Artisan::shouldReceive('call')->never();
        (new RefreshPropertyRagDocument((int) $property->id))->handle(app(RagDocumentService::class));

        $this->assertSame('indexed', $document->refresh()->index_status);
        $this->assertSame('indexed', $document->embeddings()->firstOrFail()->status);
    }

    public function test_lifecycle_refresh_deactivates_ineligible_and_deleted_property_documents(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        $document = app(RagDocumentService::class)->upsertCurrentCandidate('property:'.$property->id, $profile->profile_key);
        $property->update(['is_published' => false]);

        (new RefreshPropertyRagDocument((int) $property->id))->handle(app(RagDocumentService::class));
        $this->assertFalse($document->refresh()->is_eligible);
        $this->assertSame('inactive', $document->index_status);

        $second = $this->publicProperty();
        $deletedDocument = app(RagDocumentService::class)->upsertCurrentCandidate('property:'.$second->id, $profile->profile_key);
        $second->delete();
        (new RefreshPropertyRagDocument((int) $second->id))->handle(app(RagDocumentService::class));
        $this->assertFalse($deletedDocument->refresh()->is_eligible);
        $this->assertSame('inactive', $deletedDocument->index_status);
    }

    public function test_phase_cascade_delete_deactivates_phase_and_property_rag_documents(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        $phase = $property->phase;
        $projectDocument = app(RagDocumentService::class)->upsertCurrentCandidate('project:'.$phase->project_id, $profile->profile_key);
        $phaseDocument = app(RagDocumentService::class)->upsertCurrentCandidate('phase:'.$phase->id, $profile->profile_key);
        $propertyDocument = app(RagDocumentService::class)->upsertCurrentCandidate('property:'.$property->id, $profile->profile_key);
        Queue::fake();

        $phase->delete();

        $deactivation = Queue::pushed(DeactivateRagDocuments::class)->first();
        $this->assertNotNull($deactivation);
        $this->assertSame(['phase:'.$phase->id, 'property:'.$property->id], $deactivation->documentKeys);
        Queue::assertPushed(RefreshRagDocument::class, fn ($job) => $job->documentKey === 'project:'.$phase->project_id && $job->afterCommit);

        $deactivation->handle(app(RagDocumentService::class));
        $this->assertFalse($phaseDocument->refresh()->is_eligible);
        $this->assertFalse($propertyDocument->refresh()->is_eligible);
        $this->assertTrue($projectDocument->refresh()->is_eligible);
        $this->assertSame('inactive', $phaseDocument->index_status);
        $this->assertSame('inactive', $propertyDocument->index_status);
    }

    public function test_phase_deletion_chunks_more_than_one_hundred_property_documents_and_deactivates_all(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $project = Project::factory()->create(['is_published' => true, 'status' => true]);
        $phase = Phase::factory()->create(['project_id' => $project->id, 'is_published' => true, 'status' => true]);
        $properties = $this->createPublicProperties($phase, 101);
        $documents = collect(['phase:'.$phase->id])
            ->merge($properties->map(fn (Property $property) => 'property:'.$property->id))
            ->map(fn (string $key) => app(RagDocumentService::class)->upsertCurrentCandidate($key, $profile->profile_key));
        Queue::fake();

        $phase->delete();

        $jobs = Queue::pushed(DeactivateRagDocuments::class);
        $keys = $jobs->flatMap(function (DeactivateRagDocuments $job): array {
            $this->assertLessThanOrEqual(100, count($job->documentKeys));

            return $job->documentKeys;
        });
        $this->assertCount(102, $keys);
        $this->assertCount(102, $keys->unique());
        foreach ($jobs as $job) {
            $job->handle(app(RagDocumentService::class));
        }
        foreach ($documents as $document) {
            $this->assertFalse($document->refresh()->is_eligible);
            $this->assertSame('inactive', $document->index_status);
        }
    }

    public function test_project_deletion_chunks_multiple_phase_documents_and_deactivates_all_descendants(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $project = Project::factory()->create(['is_published' => true, 'status' => true]);
        $phases = collect([1, 2])->map(fn () => Phase::factory()->create([
            'project_id' => $project->id, 'is_published' => true, 'status' => true,
        ]));
        $properties = $this->createPublicProperties($phases[0], 51)
            ->merge($this->createPublicProperties($phases[1], 50));
        $keys = collect(['project:'.$project->id])
            ->merge($phases->map(fn (Phase $phase) => 'phase:'.$phase->id))
            ->merge($properties->map(fn (Property $property) => 'property:'.$property->id));
        $documents = $keys->map(fn (string $key) => app(RagDocumentService::class)
            ->upsertCurrentCandidate($key, $profile->profile_key));
        Queue::fake();

        $project->delete();

        $jobs = Queue::pushed(DeactivateRagDocuments::class);
        $queuedKeys = $jobs->flatMap(function (DeactivateRagDocuments $job): array {
            $this->assertLessThanOrEqual(100, count($job->documentKeys));

            return $job->documentKeys;
        });
        $expectedKeys = $keys->all();
        $actualKeys = $queuedKeys->all();
        sort($expectedKeys);
        sort($actualKeys);
        $this->assertSame($expectedKeys, $actualKeys);
        $this->assertCount($queuedKeys->count(), $queuedKeys->unique());
        foreach ($jobs as $job) {
            $job->handle(app(RagDocumentService::class));
        }
        foreach ($documents as $document) {
            $this->assertFalse($document->refresh()->is_eligible);
            $this->assertSame('inactive', $document->index_status);
        }
    }

    public function test_project_deletion_rollback_preserves_source_and_active_rag_documents(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        $phase = $property->phase;
        $project = $phase->project;
        $documents = collect([
            'project:'.$project->id,
            'phase:'.$phase->id,
            'property:'.$property->id,
        ])->map(fn (string $key) => app(RagDocumentService::class)->upsertCurrentCandidate($key, $profile->profile_key));
        Queue::fake();

        try {
            DB::transaction(function () use ($project): void {
                $project->delete();
                throw new \RuntimeException('roll back project deletion');
            });
        } catch (\RuntimeException $exception) {
            $this->assertSame('roll back project deletion', $exception->getMessage());
        }

        Queue::assertNothingPushed();
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
        $this->assertDatabaseHas('phases', ['id' => $phase->id]);
        $this->assertDatabaseHas('properties', ['id' => $property->id]);
        foreach ($documents as $document) {
            $this->assertTrue($document->refresh()->is_eligible);
        }
    }

    public function test_project_cascade_delete_deactivates_project_phase_and_property_rag_documents(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        $project = $property->phase->project;
        $phase = $property->phase;
        $projectDocument = app(RagDocumentService::class)->upsertCurrentCandidate('project:'.$project->id, $profile->profile_key);
        $phaseDocument = app(RagDocumentService::class)->upsertCurrentCandidate('phase:'.$phase->id, $profile->profile_key);
        $propertyDocument = app(RagDocumentService::class)->upsertCurrentCandidate('property:'.$property->id, $profile->profile_key);
        Queue::fake();

        $project->delete();

        $deactivation = Queue::pushed(DeactivateRagDocuments::class)->first();
        $this->assertNotNull($deactivation);
        $this->assertSame([
            'project:'.$project->id, 'phase:'.$phase->id, 'property:'.$property->id,
        ], $deactivation->documentKeys);
        $deactivation->handle(app(RagDocumentService::class));

        foreach ([$projectDocument, $phaseDocument, $propertyDocument] as $document) {
            $this->assertFalse($document->refresh()->is_eligible);
            $this->assertSame('inactive', $document->index_status);
        }
    }

    public function test_lifecycle_job_fails_when_no_active_profile_exists(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'pending_validation']);
        $property = $this->publicProperty();

        try {
            (new RefreshRagDocument('property:'.$property->id))->handle(app(RagDocumentService::class));
            $this->fail('A lifecycle job without an active profile must fail and be retryable.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('active embedding profile', $exception->getMessage());
        }

        $this->assertDatabaseMissing('public_knowledge_documents', ['document_key' => 'property:'.$property->id]);
        $job = new RefreshRagDocument('property:'.$property->id);
        $this->assertSame(3, $job->tries);
        $this->assertSame([10, 30], $job->backoff);
    }

    public function test_permanently_missing_profile_lifecycle_job_is_recorded_in_failed_jobs(): void
    {
        config([
            'queue.default' => 'database',
            'queue.connections.database.connection' => 'sqlite',
            'queue.failed.driver' => 'database-uuids',
            'queue.failed.database' => 'sqlite',
        ]);
        $this->assertFalse(RagEmbeddingProfile::query()->where('status', 'active')->exists());
        $job = new RefreshRagDocument('property:999999');
        $failureException = null;
        try {
            $job->handle(app(RagDocumentService::class));
            $this->fail('A missing active profile must remain a failed lifecycle job.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('active embedding profile', $exception->getMessage());
            $failureException = $exception;
        }

        $payload = json_encode([
            'uuid' => (string) Str::uuid(),
            'displayName' => RefreshRagDocument::class,
            'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
            'data' => ['commandName' => RefreshRagDocument::class],
        ], JSON_THROW_ON_ERROR);
        app('queue.failer')->log('database', 'default', $payload, $failureException);

        $this->assertDatabaseHas('failed_jobs', [
            'connection' => 'database',
            'queue' => 'default',
        ]);
        $this->assertTrue(DB::table('failed_jobs')->where('connection', 'database')
            ->where('exception', 'like', '%active embedding profile%')->exists());
    }

    public function test_lifecycle_job_executes_embedding_and_only_finishes_with_a_valid_indexed_vector(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        $this->mock(GeminiEmbeddingClient::class)
            ->shouldReceive('generate')->once()
            ->andReturn([array_fill(0, $profile->dimensions, 0.125)]);

        (new RefreshPropertyRagDocument((int) $property->id))->handle(app(RagDocumentService::class));

        $document = PublicKnowledgeDocument::query()->where('document_key', 'property:'.$property->id)->firstOrFail();
        $embedding = PublicKnowledgeEmbedding::query()->where('document_key', $document->document_key)->firstOrFail();
        $this->assertSame('indexed', $document->index_status);
        $this->assertSame('indexed', $embedding->status);
        $this->assertNotNull($embedding->embedding);
        $this->assertSame($document->embedding_input_hash, $embedding->embedding_input_hash);
    }

    public function test_relevant_crm_change_queues_job_that_reads_committed_source_and_indexes_it(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        $document = app(RagDocumentService::class)->upsertCurrentCandidate('property:'.$property->id, $profile->profile_key);
        $originalHash = $document->content_hash;
        Queue::fake();

        $property->update(['description' => 'Committed description for queued RAG refresh.']);

        $queuedJob = Queue::pushed(RefreshPropertyRagDocument::class)->first();
        $this->assertNotNull($queuedJob);
        $this->assertSame($property->id, $queuedJob->propertyId);
        $this->assertTrue($queuedJob->afterCommit);
        $this->mock(GeminiEmbeddingClient::class)
            ->shouldReceive('generate')->once()
            ->andReturn([array_fill(0, $profile->dimensions, 0.25)]);

        $queuedJob->handle(app(RagDocumentService::class));

        $document->refresh();
        $embedding = PublicKnowledgeEmbedding::query()->where('document_key', $document->document_key)->firstOrFail();
        $this->assertNotSame($originalHash, $document->content_hash);
        $this->assertStringContainsString('Committed description for queued RAG refresh.', $document->content);
        $this->assertSame('indexed', $document->index_status);
        $this->assertSame('indexed', $embedding->status);
        $this->assertNotNull($embedding->embedding);
        $this->assertSame($document->embedding_input_hash, $embedding->embedding_input_hash);
    }

    public function test_lifecycle_embedding_failure_keeps_document_unindexed_and_logs_exhausted_job(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        $this->mock(GeminiEmbeddingClient::class)
            ->shouldReceive('generate')->once()
            ->andThrow(new \RuntimeException('mock provider failure'));
        Log::spy();
        $job = new RefreshRagDocument('property:'.$property->id);

        try {
            $job->handle(app(RagDocumentService::class));
            $this->fail('A provider failure must fail the lifecycle job.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('embedding did not complete', $exception->getMessage());
            $job->failed($exception);
        }

        $document = PublicKnowledgeDocument::query()->where('document_key', 'property:'.$property->id)->firstOrFail();
        $embedding = PublicKnowledgeEmbedding::query()->where('document_key', $document->document_key)->firstOrFail();
        $this->assertSame('failed', $document->index_status);
        $this->assertNotSame('indexed', $document->index_status);
        $this->assertSame('failed', $embedding->status);
        $this->assertNull($embedding->embedding);
        Log::assertLogged('error', fn (string $message, array $context): bool => str_contains($message, 'exhausted its retries')
            && $context['document_key'] === $document->document_key);
    }

    public function test_sync_only_deactivates_unseen_documents_after_a_successful_full_scan(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $firstProperty = $this->publicProperty();
        Artisan::call('chatbot:rag:sync', ['--limit' => 1]);
        $firstDocument = PublicKnowledgeDocument::query()->where('document_key', 'project:'.$firstProperty->phase->project_id)->firstOrFail();

        $firstProperty->phase->project->update(['is_published' => false]);
        $this->publicProperty();
        $this->artisan('chatbot:rag:sync', ['--limit' => 0, '--full-scan' => true])->assertSuccessful();

        $this->assertSame('inactive', $firstDocument->refresh()->index_status);
        $this->assertFalse($firstDocument->is_eligible);
    }

    public function test_empty_full_scan_preserves_existing_documents_without_explicit_override(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        Artisan::call('chatbot:rag:sync', ['--limit' => 3]);
        $project = $property->phase->project;
        $projectDocument = PublicKnowledgeDocument::query()
            ->where('document_key', 'project:'.$project->id)
            ->firstOrFail();
        $project->update(['is_published' => false]);

        $this->artisan('chatbot:rag:sync', [
            '--limit' => 0,
            '--full-scan' => true,
            '--dry-run' => true,
        ])->assertSuccessful();
        $this->assertTrue($projectDocument->refresh()->is_eligible);

        $this->artisan('chatbot:rag:sync', ['--limit' => 0, '--full-scan' => true])
            ->assertFailed()
            ->expectsOutputToContain('Empty full scan blocked');

        $this->assertTrue($projectDocument->refresh()->is_eligible);
        $this->assertSame('pending', $projectDocument->index_status);
    }

    public function test_empty_full_scan_can_deactivate_existing_documents_with_explicit_override(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        Artisan::call('chatbot:rag:sync', ['--limit' => 3]);
        $project = $property->phase->project;
        $projectDocument = PublicKnowledgeDocument::query()
            ->where('document_key', 'project:'.$project->id)
            ->firstOrFail();
        $project->update(['is_published' => false]);

        $this->artisan('chatbot:rag:sync', [
            '--limit' => 0,
            '--full-scan' => true,
            '--allow-empty-full-scan' => true,
        ])->assertSuccessful();

        $this->assertFalse($projectDocument->refresh()->is_eligible);
        $this->assertSame('inactive', $projectDocument->index_status);
    }

    public function test_interrupted_full_scan_keeps_previous_documents_active(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        Artisan::call('chatbot:rag:sync', ['--limit' => 3]);
        $document = PublicKnowledgeDocument::query()
            ->where('document_key', 'project:'.$property->phase->project_id)
            ->firstOrFail();

        $this->mock(PublicKnowledgeDocumentBuilder::class)
            ->shouldReceive('iterateEligibleDocuments')
            ->once()
            ->andReturnUsing(static function (): \Generator {
                throw new \RuntimeException('Simulated interrupted source scan.');
                yield [];
            });

        try {
            Artisan::call('chatbot:rag:sync', ['--limit' => 0, '--full-scan' => true]);
            $this->fail('The simulated interruption should fail the full scan.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated interrupted source scan.', $exception->getMessage());
        }

        $this->assertSame('pending', $document->refresh()->index_status);
        $this->assertTrue($document->is_eligible);
    }

    public function test_embed_command_does_not_regenerate_indexed_vectors(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $this->publicProperty();
        Artisan::call('chatbot:rag:sync', ['--limit' => 3]);
        $vectors = array_fill(0, 3, array_fill(0, $profile->dimensions, 0.125));

        $this->mock(GeminiEmbeddingClient::class)
            ->shouldReceive('generate')
            ->once()
            ->andReturn($vectors);

        $this->artisan('chatbot:rag:embed', ['--limit' => 3, '--batch-size' => 3])->assertSuccessful();
        $this->assertSame(3, PublicKnowledgeEmbedding::query()->where('status', 'indexed')->count());
        $this->artisan('chatbot:rag:embed', ['--limit' => 3])->assertSuccessful();
        $this->assertSame(3, PublicKnowledgeEmbedding::query()->where('status', 'indexed')->count());
    }

    public function test_embed_command_processes_more_than_three_documents_in_bounded_batches(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $this->publicProperty();
        $this->publicProperty();
        Artisan::call('chatbot:rag:sync', ['--limit' => 6]);

        $this->mock(GeminiEmbeddingClient::class)
            ->shouldReceive('generate')
            ->times(3)
            ->withArgs(fn (array $inputs, int $dimensions, string $model): bool => count($inputs) <= 2 && $dimensions === 1536 && $model === 'gemini-embedding-2')
            ->andReturnUsing(fn (array $inputs): array => array_fill(0, count($inputs), array_fill(0, 1536, 0.125)));

        $this->artisan('chatbot:rag:embed', ['--limit' => 6, '--batch-size' => 2])->assertSuccessful();
        $this->assertSame(6, PublicKnowledgeEmbedding::query()->where('status', 'indexed')->count());
        $this->artisan('chatbot:rag:embed', ['--limit' => 101])->assertExitCode(2);
        $this->artisan('chatbot:rag:embed', ['--limit' => 6, '--batch-size' => 101])->assertExitCode(2);
    }

    public function test_embed_command_retries_failed_documents_and_marks_provider_errors_safely(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        Artisan::call('chatbot:rag:sync', ['--limit' => 1]);
        $document = PublicKnowledgeDocument::query()->where('document_key', 'project:'.$property->phase->project_id)->first();
        $this->assertNotNull($document);
        app(RagEmbeddingService::class)->markFailed($document->document_key, $profile->profile_key, $document->embedding_input_hash, 'provider_timeout');

        $this->mock(GeminiEmbeddingClient::class)
            ->shouldReceive('generate')
            ->once()
            ->andReturn(array_fill(0, 1, array_fill(0, $profile->dimensions, 0.125)));
        $this->artisan('chatbot:rag:embed', ['--limit' => 1, '--retry-failed' => true])->assertSuccessful();
        $this->assertSame('indexed', $document->refresh()->index_status);

        $property->phase->project->update(['is_published' => false]);
        $otherProperty = $this->publicProperty();
        Artisan::call('chatbot:rag:sync', ['--limit' => 1]);
        $otherDocument = PublicKnowledgeDocument::query()->where('document_key', 'project:'.$otherProperty->phase->project_id)->first();
        $this->mock(GeminiEmbeddingClient::class)
            ->shouldReceive('generate')
            ->once()
            ->andThrow(new \RuntimeException('Do not log provider response text or credentials.'));
        $this->artisan('chatbot:rag:embed', ['--limit' => 1])->assertFailed();
        $this->assertSame('failed', $otherDocument->refresh()->index_status);
    }

    public function test_embed_command_fails_when_failed_state_cannot_be_persisted(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        Artisan::call('chatbot:rag:sync', ['--limit' => 1]);
        $document = PublicKnowledgeDocument::query()
            ->where('document_key', 'project:'.$property->phase->project_id)
            ->firstOrFail();

        $this->mock(GeminiEmbeddingClient::class)
            ->shouldReceive('generate')
            ->once()
            ->andThrow(new \RuntimeException('Provider details must not be exposed.'));
        $this->mock(RagEmbeddingService::class)
            ->shouldReceive('markFailed')
            ->once()
            ->andThrow(new \RuntimeException('State persistence failed.'));

        $this->artisan('chatbot:rag:embed', ['--limit' => 1])
            ->assertFailed()
            ->expectsOutputToContain('state update failures 1');
        $this->assertSame('pending', $document->refresh()->index_status);
    }

    public function test_embedding_profile_must_match_document_and_vector_must_match_dimensions(): void
    {
        $profiles = app(RagEmbeddingProfileService::class);
        $profile = $profiles->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $otherConfiguration = config('chatbot-rag.gemini_embedding_2');
        $otherConfiguration['profile_key'] = 'gemini-embedding-2-text-v1-768';
        $otherConfiguration['dimensions'] = 768;
        $otherProfile = $profiles->createCandidateProfile($otherConfiguration);
        $otherProfile->update(['status' => 'active']);
        $document = app(RagDocumentService::class)->upsertCurrentCandidate(
            'property:'.$this->publicProperty()->id,
            $profile->profile_key,
        );
        $embeddingService = app(RagEmbeddingService::class);
        $validVector = array_fill(0, $profile->dimensions, 0.01);

        try {
            $embeddingService->storeGeneratedEmbedding($document->document_key, $otherProfile->profile_key, $document->embedding_input_hash, array_fill(0, 768, 0.01));
            $this->fail('A profile unrelated to the current document must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('does not match', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $embeddingService->storeGeneratedEmbedding($document->document_key, $profile->profile_key, $document->embedding_input_hash, array_slice($validVector, 1));
    }

    public function test_embedding_rejects_non_finite_vector_values(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        $document = app(RagDocumentService::class)->upsertCurrentCandidate('property:'.$property->id, $profile->profile_key);
        $vector = array_fill(0, $profile->dimensions, 0.01);
        $vector[0] = INF;

        $this->expectException(InvalidArgumentException::class);
        app(RagEmbeddingService::class)->storeGeneratedEmbedding(
            $document->document_key,
            $profile->profile_key,
            $document->embedding_input_hash,
            $vector,
        );
    }

    public function test_embedding_lifecycle_moves_pending_to_indexed_failed_and_inactive(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->update(['status' => 'active']);
        $property = $this->publicProperty();
        $documentService = app(RagDocumentService::class);
        $document = $documentService->upsertCurrentCandidate('property:'.$property->id, $profile->profile_key);
        $this->assertSame('pending', $document->index_status);
        $this->assertSame('pending', $document->embeddings()->first()->status);

        $embeddingService = app(RagEmbeddingService::class);
        $indexed = $embeddingService->storeGeneratedEmbedding(
            $document->document_key,
            $profile->profile_key,
            $document->embedding_input_hash,
            array_fill(0, $profile->dimensions, 0.125),
        );
        $this->assertSame('indexed', $indexed->status);
        $this->assertSame('indexed', $document->refresh()->index_status);

        $embeddingService->markFailed($document->document_key, $profile->profile_key, $document->embedding_input_hash, 'provider_timeout');
        $this->assertSame('failed', $document->refresh()->index_status);
        $this->assertSame('failed', $document->embeddings()->first()->status);

        $property->update(['is_published' => false]);
        $this->assertNull($documentService->upsertCurrentCandidate($document->document_key, $profile->profile_key));
        $this->assertSame('inactive', $document->refresh()->index_status);
        $this->assertFalse($document->is_eligible);
        $this->assertSame('inactive', $document->embeddings()->first()->status);
        $this->assertNull($document->embeddings()->first()->embedding);

        $property->update(['is_published' => true]);
        $resynced = $documentService->upsertCurrentCandidate($document->document_key, $profile->profile_key);
        $this->assertSame('pending', $resynced->index_status);
        $this->assertTrue($resynced->is_eligible);
        $this->assertSame('pending', $resynced->embeddings()->first()->status);
    }

    public function test_public_database_access_is_not_granted_by_rag_migrations(): void
    {
        $migrationText = file_get_contents(database_path('migrations/rag/2026_12_03_000001_create_rag_profiles_and_documents.php'))
            .file_get_contents(database_path('migrations/rag/2026_12_03_000002_create_public_knowledge_embeddings.php'))
            .file_get_contents(database_path('migrations/rag/2026_12_03_000003_harden_rag_embedding_profiles.php'));

        $this->assertStringContainsString('ENABLE ROW LEVEL SECURITY', $migrationText);
        $this->assertStringContainsString('REVOKE ALL ON TABLE', $migrationText);
        $this->assertStringContainsString('REVOKE ALL ON SCHEMA', $migrationText);
        $this->assertStringContainsString('FROM authenticated', $migrationText);
        $this->assertStringContainsString('FROM anon', $migrationText);
        $this->assertStringNotContainsString('CREATE POLICY', $migrationText);
        $this->assertStringNotContainsString('GRANT SELECT', $migrationText);
        $this->assertStringContainsString('CREATE TRIGGER rag_embedding_profiles_guard', $migrationText);
    }

    public function test_sqlite_remains_the_crm_default_and_rag_models_use_a_separate_connection(): void
    {
        config(['chatbot-rag.connection' => 'pgsql_rag']);
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame('pgsql_rag', (new RagEmbeddingProfile)->getConnectionName());
        config(['chatbot-rag.connection' => 'sqlite']);
        $this->assertSame('sqlite', (new RagEmbeddingProfile)->getConnectionName());
        $this->assertSame('sqlite', DB::connection()->getDriverName());
    }

    private function createRagTestTables(): void
    {
        Schema::connection('sqlite')->create('rag_embedding_profiles', function ($table): void {
            $table->string('profile_key')->primary();
            $table->string('provider');
            $table->string('model');
            $table->string('model_version');
            $table->integer('dimensions');
            $table->string('distance_metric')->default('cosine');
            $table->string('input_format_version');
            $table->string('query_format_version');
            $table->string('document_format_version');
            $table->string('status')->default('pending_validation');
            $table->timestamps();
            $table->unique(['profile_key', 'dimensions']);
        });
        Schema::connection('sqlite')->create('public_knowledge_documents', function ($table): void {
            $table->string('document_key')->primary();
            $table->string('document_type');
            $table->string('source_type');
            $table->unsignedBigInteger('source_id');
            $table->string('source_reference')->nullable();
            $table->string('title')->nullable();
            $table->text('content');
            $table->json('metadata');
            $table->unsignedInteger('document_version');
            $table->char('content_hash', 64);
            $table->char('embedding_input_hash', 64);
            $table->string('current_profile_key')->nullable();
            $table->boolean('is_eligible')->default(false);
            $table->string('index_status')->default('inactive');
            $table->timestamp('last_synced_at')->nullable();
            $table->uuid('last_sync_run_id')->nullable();
            $table->timestamps();
            $table->unique(['source_type', 'source_id']);
            $table->foreign('current_profile_key')->references('profile_key')->on('rag_embedding_profiles');
        });
        Schema::connection('sqlite')->create('public_knowledge_embeddings', function ($table): void {
            $table->id();
            $table->string('document_key');
            $table->string('profile_key');
            $table->integer('dimensions');
            $table->text('embedding')->nullable();
            $table->char('embedding_input_hash', 64);
            $table->string('status')->default('pending');
            $table->string('error_code')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
            $table->unique(['profile_key', 'document_key']);
            $table->foreign('document_key')->references('document_key')->on('public_knowledge_documents');
            $table->foreign(['profile_key', 'dimensions'])->references(['profile_key', 'dimensions'])->on('rag_embedding_profiles');
        });
    }

    private function publicProperty(): Property
    {
        $project = Project::factory()->create([
            'status' => true,
            'is_published' => true,
            'published_at' => null,
            'label' => 'RAG public project',
            'city' => 'Rabat',
        ]);
        $phase = Phase::factory()->create([
            'project_id' => $project->id,
            'status' => true,
            'is_published' => true,
            'published_at' => null,
        ]);
        $type = PropertyType::factory()->create(['fields' => []]);

        return Property::factory()->create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $this->available->id,
            'is_published' => true,
            'published_at' => null,
            'price' => 777777,
            'description' => 'Public description with no current pricing in RAG payload.',
        ]);
    }

    /** @return Collection<int, Property> */
    private function createPublicProperties(Phase $phase, int $count): Collection
    {
        $type = PropertyType::factory()->create(['fields' => []]);

        return collect(range(1, $count))->map(fn (int $index): Property => Property::factory()->create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $this->available->id,
            'is_published' => true,
            'published_at' => null,
            'price' => 700000 + $index,
            'description' => 'Public deletion scale fixture '.$index,
        ]));
    }
}
