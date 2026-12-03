<?php

namespace Tests\Feature\Chatbot;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\Rag\PublicKnowledgeDocument;
use App\Models\Rag\PublicKnowledgeEmbedding;
use App\Models\Rag\RagEmbeddingProfile;
use App\Services\Chatbot\Rag\GeminiEmbedding2InputFormatter;
use App\Services\Chatbot\Rag\RagDocumentService;
use App\Services\Chatbot\Rag\RagEmbeddingProfileService;
use App\Services\Chatbot\Rag\RagEmbeddingService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
        $this->assertSame('pending_validation', $profile->status);
        $this->assertSame($profile->profile_key, $service->createCandidateProfile()->profile_key);
        $this->assertSame(1, RagEmbeddingProfile::query()->count());

        $invalid = config('chatbot-rag.gemini_embedding_2');
        $invalid['dimensions'] = 3073;
        $this->expectException(InvalidArgumentException::class);
        $service->validateConfiguration($invalid);
    }

    public function test_input_formatter_uses_stable_versioned_gemini_templates(): void
    {
        $formatter = app(GeminiEmbedding2InputFormatter::class);

        $this->assertSame('task: search result | query: maisons Ã  Rabat', $formatter->formatQuery('maisons Ã  Rabat'));
        $this->assertSame('title: Projet public | text: Description publique', $formatter->formatDocument('Projet public', 'Description publique'));
        $this->assertSame('title: none | text: Description', $formatter->formatDocument(null, 'Description'));
        $this->expectException(InvalidArgumentException::class);
        $formatter->formatQuery('query', 'dataset-v2');
    }

    public function test_document_key_is_unique_and_upsert_is_idempotent(): void
    {
        $profile = app(RagEmbeddingProfileService::class)->createCandidateProfile();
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

    public function test_embedding_profile_must_match_document_and_vector_must_match_dimensions(): void
    {
        $profiles = app(RagEmbeddingProfileService::class);
        $profile = $profiles->createCandidateProfile();
        $otherConfiguration = config('chatbot-rag.gemini_embedding_2');
        $otherConfiguration['profile_key'] = 'gemini-embedding-2-text-v1-768';
        $otherConfiguration['dimensions'] = 768;
        $otherProfile = $profiles->createCandidateProfile($otherConfiguration);
        $otherProfile->update(['status' => 'active']);
        $document = app(RagDocumentService::class)->upsertCurrentCandidate(
            'property:'.$this->publicProperty()->id,
            $profile->profile_key,
        );
        $profile->update(['status' => 'active']);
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
        $property = $this->publicProperty();
        $document = app(RagDocumentService::class)->upsertCurrentCandidate('property:'.$property->id, $profile->profile_key);
        $profile->update(['status' => 'active']);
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
        $property = $this->publicProperty();
        $documentService = app(RagDocumentService::class);
        $document = $documentService->upsertCurrentCandidate('property:'.$property->id, $profile->profile_key);
        $this->assertSame('pending', $document->index_status);
        $this->assertSame('pending', $document->embeddings()->first()->status);

        $profile->update(['status' => 'active']);
        $embeddingService = app(RagEmbeddingService::class);
        $indexed = $embeddingService->storeGeneratedEmbedding(
            $document->document_key,
            $profile->profile_key,
            $document->embedding_input_hash,
            array_fill(0, $profile->dimensions, 0.125),
        );
        $this->assertSame('indexed', $indexed->status);
        $this->assertSame('indexed', $document->refresh()->index_status);

        $embeddingService->markFailed($document->document_key, $profile->profile_key, 'provider_timeout');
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
            .file_get_contents(database_path('migrations/rag/2026_12_03_000002_create_public_knowledge_embeddings.php'));

        $this->assertStringContainsString('ENABLE ROW LEVEL SECURITY', $migrationText);
        $this->assertStringContainsString('REVOKE ALL ON TABLE', $migrationText);
        $this->assertStringContainsString('REVOKE ALL ON SCHEMA', $migrationText);
        $this->assertStringContainsString('FROM authenticated', $migrationText);
        $this->assertStringContainsString('FROM anon', $migrationText);
        $this->assertStringNotContainsString('CREATE POLICY', $migrationText);
        $this->assertStringNotContainsString('GRANT SELECT', $migrationText);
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
}
