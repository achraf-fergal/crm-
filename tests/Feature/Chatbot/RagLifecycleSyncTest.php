<?php

namespace Tests\Feature\Chatbot;

use App\Jobs\DeactivateRagDocuments;
use App\Jobs\RefreshPropertyAttributeRagDocuments;
use App\Jobs\RefreshPropertyRagDocument;
use App\Jobs\RefreshRagDocument;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\Rag\PublicKnowledgeDocument;
use App\Models\Rag\PublicKnowledgeEmbedding;
use App\Models\Rag\RagEmbeddingProfile;
use App\Services\Chatbot\Rag\GeminiEmbeddingClient;
use App\Services\Chatbot\Rag\RagDocumentService;
use App\Services\Chatbot\Rag\RagEmbeddingProfileService;
use App\Services\Chatbot\Rag\RagEmbeddingService;
use App\Services\PropertyAttributeRagRefreshDispatcher;
use App\Services\PropertyAttributeValueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class RagLifecycleSyncTest extends TestCase
{
    use RefreshDatabase;

    private PropertyStatus $available;

    private PropertyStatus $sold;

    protected function setUp(): void
    {
        parent::setUp();
        config(['chatbot-rag.connection' => 'sqlite']);
        $this->createRagTestTables();
        $this->available = PropertyStatus::factory()->available()->create();
        $this->sold = PropertyStatus::factory()->sold()->create();
    }

    public function test_lifecycle_dispatch_covers_property_project_phase_events_and_deactivation(): void
    {
        Queue::fake();

        $project = Project::factory()->create(['status' => true, 'is_published' => true]);
        Queue::assertPushed(RefreshRagDocument::class, fn ($job) => $job->documentKey === 'project:'.$project->id && $job->afterCommit === true);

        $phase = Phase::factory()->create(['project_id' => $project->id, 'status' => true, 'is_published' => true]);
        Queue::assertPushed(RefreshRagDocument::class, fn ($job) => $job->documentKey === 'phase:'.$phase->id && $job->afterCommit === true);

        $type = PropertyType::factory()->create(['fields' => []]);
        $property = Property::factory()->create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $this->available->id,
            'is_published' => true,
        ]);
        Queue::assertPushed(RefreshPropertyRagDocument::class, fn ($job) => $job->propertyId === $property->id && $job->afterCommit === true);

        // Unpublish and availability change both dispatch property refresh
        Queue::fake();
        $property->update(['property_status_id' => $this->sold->id]);
        Queue::assertPushed(RefreshPropertyRagDocument::class, fn ($job) => $job->propertyId === $property->id);

        Queue::fake();
        $property->update(['is_published' => false]);
        Queue::assertPushed(RefreshPropertyRagDocument::class, fn ($job) => $job->propertyId === $property->id);

        // Project deletion dispatches bounded deactivation for project, phase, and property
        Queue::fake();
        $project->delete();
        Queue::assertPushed(DeactivateRagDocuments::class, function (DeactivateRagDocuments $job) use ($project, $phase, $property): bool {
            return in_array('project:'.$project->id, $job->documentKeys, true)
                && in_array('phase:'.$phase->id, $job->documentKeys, true)
                && in_array('property:'.$property->id, $job->documentKeys, true);
        });
    }

    public function test_eav_semantic_deletion_rebuilds_from_latest_sqlite_and_removes_old_content(): void
    {
        $profile = $this->activateProfile();
        $this->bindFakeGeminiClient($profile->dimensions);

        $oldType = PropertyType::factory()->create(['fields' => []]);
        $newType = PropertyType::factory()->create(['fields' => []]);
        $project = Project::factory()->create(['status' => true, 'is_published' => true]);
        $phase = Phase::factory()->create(['project_id' => $project->id, 'status' => true, 'is_published' => true]);
        $property = Property::factory()->create([
            'phase_id' => $phase->id,
            'property_type_id' => $oldType->id,
            'property_status_id' => $this->available->id,
            'is_published' => true,
        ]);

        $attribute = PropertyAttribute::create([
            'column_key' => 'rooftop_lounge',
            'column_name' => 'Rooftop Lounge',
            'data_type' => 'text',
            'status' => 'approved',
            'is_active' => true,
            'is_public' => true,
            'is_semantic' => true,
            'is_chatbot_visible' => true,
        ]);
        $attribute->propertyTypes()->sync([$oldType->id]);

        $service = app(PropertyAttributeValueService::class);
        $service->save($property, ['rooftop_lounge' => 'Private sunset terrace']);

        (new RefreshPropertyRagDocument($property->id))->handle(app(RagDocumentService::class));
        $doc = PublicKnowledgeDocument::query()->findOrFail('property:'.$property->id);
        $this->assertStringContainsString('Private sunset terrace', $doc->content);
        $this->assertSame('indexed', $doc->index_status);

        // Change property type so old semantic value is removed
        Queue::fake();
        $property->update(['property_type_id' => $newType->id]);
        $service->save($property, []);
        Queue::assertPushed(RefreshPropertyRagDocument::class, fn ($job) => $job->propertyId === $property->id && $job->afterCommit === true);

        (new RefreshPropertyRagDocument($property->id))->handle(app(RagDocumentService::class));
        $doc->refresh();
        $this->assertStringNotContainsString('Private sunset terrace', $doc->content);
        $this->assertSame('indexed', $doc->index_status);
    }

    public function test_attribute_refresh_dispatches_all_101_affected_properties_in_bounded_chunks(): void
    {
        $attribute = PropertyAttribute::create([
            'column_key' => 'pool_access_101',
            'column_name' => 'Pool access',
            'data_type' => 'text',
            'status' => 'approved',
            'is_active' => true,
            'is_public' => true,
            'is_semantic' => true,
            'is_chatbot_visible' => true,
        ]);
        $properties = Property::factory()->count(101)->create();
        foreach ($properties->chunk(50) as $chunk) {
            DB::table('property_attribute_values')->insert($chunk->map(fn (Property $property) => [
                'property_id' => $property->id,
                'attribute_key' => $attribute->column_key,
                'value_boolean' => null,
                'value_integer' => null,
                'value_number' => null,
                'value_text' => 'yes',
                'source_header' => 'Pool access',
                'created_at' => now(),
                'updated_at' => now(),
            ])->all());
        }

        Queue::fake();
        app(PropertyAttributeRagRefreshDispatcher::class)->dispatchAttribute($attribute);
        Queue::assertPushed(RefreshPropertyAttributeRagDocuments::class, fn ($job) => $job->attributeKey === $attribute->column_key && $job->afterCommit === true);

        (new RefreshPropertyAttributeRagDocuments($attribute->column_key))->handle();
        Queue::assertPushed(RefreshPropertyRagDocument::class, 100);
        Queue::assertPushed(RefreshPropertyAttributeRagDocuments::class, 2);

        (new RefreshPropertyAttributeRagDocuments($attribute->column_key, (int) $properties[99]->id))->handle();
        Queue::assertPushed(RefreshPropertyRagDocument::class, 101);
        $dispatchedIds = Queue::pushed(RefreshPropertyRagDocument::class)->pluck('propertyId')->sort()->values()->all();
        $this->assertSame($properties->pluck('id')->sort()->values()->all(), $dispatchedIds);
    }

    public function test_dispatch_occurs_after_commit_and_is_discarded_on_rollback(): void
    {
        Queue::fake();

        try {
            DB::transaction(function (): void {
                $project = Project::factory()->create(['status' => true, 'is_published' => true]);
                Phase::factory()->create(['project_id' => $project->id, 'status' => true, 'is_published' => true]);
                throw new RuntimeException('Simulated rollback');
            });
        } catch (RuntimeException) {
            // Expected rollback
        }

        Queue::assertNothingPushed();
    }

    public function test_failed_embedding_is_recorded_without_deactivating_eligible_document_and_is_retryable(): void
    {
        $profile = $this->activateProfile();
        $property = $this->createPublicProperty();
        $documentKey = 'property:'.$property->id;

        $this->app->instance(GeminiEmbeddingClient::class, new class extends GeminiEmbeddingClient
        {
            public function generate(array $inputs, int $dimensions, string $model, int $timeoutSeconds = 60): array
            {
                throw new RuntimeException('Temporary Gemini outage');
            }
        });

        try {
            (new RefreshPropertyRagDocument($property->id))->handle(app(RagDocumentService::class));
            $this->fail('Expected RefreshPropertyRagDocument to fail when provider fails.');
        } catch (RuntimeException) {
            // Expected failure so queue worker can retry
        }

        $doc = PublicKnowledgeDocument::query()->findOrFail($documentKey);
        $embedding = PublicKnowledgeEmbedding::query()->where('document_key', $documentKey)->firstOrFail();
        $this->assertTrue($doc->is_eligible);
        $this->assertSame('failed', $doc->index_status);
        $this->assertSame('failed', $embedding->status);
        $this->assertSame('gemini_request_failed', $embedding->error_code);

        // Provider recovers and retry succeeds
        $this->bindFakeGeminiClient($profile->dimensions);
        (new RefreshPropertyRagDocument($property->id))->handle(app(RagDocumentService::class));

        $doc->refresh();
        $embedding->refresh();
        $this->assertTrue($doc->is_eligible);
        $this->assertSame('indexed', $doc->index_status);
        $this->assertSame('indexed', $embedding->status);
        $this->assertNotNull($embedding->embedding);
    }

    public function test_stale_job_cannot_overwrite_newer_source_hash(): void
    {
        $profile = $this->activateProfile();
        $property = $this->createPublicProperty();
        $documentKey = 'property:'.$property->id;

        $documents = app(RagDocumentService::class);
        $firstDoc = $documents->upsertCurrentCandidate($documentKey, $profile->profile_key);
        $staleInputHash = (string) $firstDoc->embedding_input_hash;

        // Source changes in SQLite and newer candidate is upserted
        $property->update(['title' => 'Newer Authoritative Title']);
        $newerDoc = $documents->upsertCurrentCandidate($documentKey, $profile->profile_key);
        $this->assertNotSame($staleInputHash, (string) $newerDoc->embedding_input_hash);

        $this->expectException(InvalidArgumentException::class);
        app(RagEmbeddingService::class)->storeGeneratedEmbedding(
            $documentKey,
            $profile->profile_key,
            $staleInputHash,
            array_fill(0, $profile->dimensions, 0.1),
        );
    }

    private function createPublicProperty(): Property
    {
        $project = Project::factory()->create(['status' => true, 'is_published' => true, 'label' => 'RAG Sync Project', 'city' => 'Rabat']);
        $phase = Phase::factory()->create(['project_id' => $project->id, 'status' => true, 'is_published' => true]);
        $type = PropertyType::factory()->create(['fields' => []]);

        return Property::factory()->create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $this->available->id,
            'is_published' => true,
            'published_at' => null,
            'description' => 'Eligible public property for RAG sync.',
        ]);
    }

    private function activateProfile(): RagEmbeddingProfile
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
        $profile->forceFill(['status' => 'active', 'validated_at' => now()])->save();

        return $profile;
    }

    private function bindFakeGeminiClient(int $dimensions): void
    {
        $this->app->instance(GeminiEmbeddingClient::class, new class($dimensions) extends GeminiEmbeddingClient
        {
            public function __construct(private readonly int $dimensions) {}

            public function generate(array $inputs, int $dimensions, string $model, int $timeoutSeconds = 60): array
            {
                return array_map(fn (): array => array_fill(0, $this->dimensions, 0.05), $inputs);
            }
        });
    }

    private function createRagTestTables(): void
    {
        Schema::connection('sqlite')->dropIfExists('public_knowledge_embeddings');
        Schema::connection('sqlite')->dropIfExists('public_knowledge_documents');
        Schema::connection('sqlite')->dropIfExists('rag_embedding_profiles');

        Schema::connection('sqlite')->create('rag_embedding_profiles', function ($table): void {
            $table->string('profile_key')->primary();
            $table->string('provider');
            $table->string('model');
            $table->string('model_version');
            $table->integer('dimensions');
            $table->string('distance_metric');
            $table->string('input_format_version');
            $table->string('query_format_version');
            $table->string('document_format_version');
            $table->string('status');
            $table->timestamp('validated_at')->nullable();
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
}
