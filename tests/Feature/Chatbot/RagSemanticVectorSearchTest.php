<?php

namespace Tests\Feature\Chatbot;

use App\Ai\Tools\SearchAvailableProperties;
use App\Ai\Tools\SearchPublicKnowledge;
use App\Console\Commands\ChatbotRagSearch;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Services\Chatbot\PublicKnowledgeDocumentBuilder;
use App\Services\Chatbot\Rag\GeminiEmbeddingClient;
use App\Services\Chatbot\Rag\RagCandidateRevalidationService;
use App\Services\Chatbot\Rag\RagRuntimeAccessException;
use App\Services\Chatbot\Rag\RagRuntimeConnectionGuard;
use App\Services\Chatbot\Rag\RagSemanticVectorSearchService;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Laravel\Ai\Tools\Request;
use Mockery;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;

class RagSemanticVectorSearchTest extends TestCase
{
    use RefreshDatabase;

    private PropertyStatus $available;

    protected function setUp(): void
    {
        parent::setUp();
        $this->available = PropertyStatus::factory()->available()->create();
    }

    public function test_search_uses_validated_profile_query_format_cosine_and_bounded_top_k(): void
    {
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('selectOne')->once()->withArgs(function (string $query, array $bindings): bool {
            return str_contains($query, 'FROM "chatbot".rag_embedding_profiles')
                && $bindings === ['gemini-embedding-2-text-v1-1536', 'active'];
        })->andReturn($this->activeProfile());
        $rows = [
            (object) ['document_key' => 'phase:7', 'document_type' => 'phase', 'source_type' => 'phase', 'source_id' => 7, 'similarity' => 0.91, 'content_hash' => str_repeat('b', 64)],
            (object) ['document_key' => 'project:4', 'document_type' => 'project', 'source_type' => 'project', 'source_id' => 4, 'similarity' => 0.91, 'content_hash' => str_repeat('a', 64)],
        ];
        $connection->shouldReceive('select')->once()->withArgs(function (string $query, array $bindings): bool {
            $cosineOrder = 'ORDER BY embedding.embedding OPERATOR(extensions.<=>) CAST(? AS extensions.vector) ASC';

            return str_contains($query, 'OPERATOR(extensions.<=>)')
                && str_contains($query, $cosineOrder.', document.document_key ASC')
                && str_contains($query, 'LIMIT CAST(? AS integer)')
                && str_contains($query, 'document.is_eligible IS TRUE')
                && str_contains($query, 'embedding.embedding_input_hash = document.embedding_input_hash')
                && ! preg_match('/document\.content\s*,/', $query)
                && $bindings[1] === 'gemini-embedding-2-text-v1-1536'
                && $bindings[0] === $bindings[2]
                && end($bindings) === 2;
        })->andReturn($rows);
        $this->bindSearchDependencies($connection);
        $client = Mockery::mock(GeminiEmbeddingClient::class);
        $client->shouldReceive('generate')->once()->with(
            ['task: search result | query: public project in Rabat'],
            1536,
            'gemini-embedding-2',
            20,
        )->andReturn([array_fill(0, 1536, 0.125)]);
        $this->app->instance(GeminiEmbeddingClient::class, $client);

        $results = app(RagSemanticVectorSearchService::class)->search('public project in Rabat', 2);

        $this->assertSame(['phase:7', 'project:4'], array_column($results, 'document_key'));
        $this->assertSame([0.91, 0.91], array_column($results, 'similarity'));
        $this->assertSame([str_repeat('b', 64), str_repeat('a', 64)], array_column($results, 'content_hash'));
    }

    public function test_wrong_query_vector_dimensions_are_rejected_before_vector_search(): void
    {
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('selectOne')->once()->andReturn($this->activeProfile());
        $connection->shouldReceive('select')->never();
        $this->bindSearchDependencies($connection);
        $client = Mockery::mock(GeminiEmbeddingClient::class);
        $client->shouldReceive('generate')->once()->andReturn([array_fill(0, 1535, 0.125)]);
        $this->app->instance(GeminiEmbeddingClient::class, $client);

        $this->expectException(InvalidArgumentException::class);
        app(RagSemanticVectorSearchService::class)->search('dimension check');
    }

    public function test_wrong_profile_or_query_format_is_rejected_before_gemini_request(): void
    {
        $profile = $this->activeProfile();
        $profile->query_format_version = 'unapproved-query-format';
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('selectOne')->once()->andReturn($profile);
        $connection->shouldReceive('select')->never();
        $this->bindSearchDependencies($connection);
        $client = Mockery::mock(GeminiEmbeddingClient::class);
        $client->shouldReceive('generate')->never();
        $this->app->instance(GeminiEmbeddingClient::class, $client);

        $this->expectException(RagRuntimeAccessException::class);
        app(RagSemanticVectorSearchService::class)->search('wrong query format');
    }

    public function test_top_k_is_rejected_above_the_configured_bound_without_provider_or_database_calls(): void
    {
        $guard = Mockery::mock(RagRuntimeConnectionGuard::class);
        $guard->shouldReceive('connection')->never();
        $this->app->instance(RagRuntimeConnectionGuard::class, $guard);
        $client = Mockery::mock(GeminiEmbeddingClient::class);
        $client->shouldReceive('generate')->never();
        $this->app->instance(GeminiEmbeddingClient::class, $client);

        $this->expectException(InvalidArgumentException::class);
        app(RagSemanticVectorSearchService::class)->search('bounded query', 21);
    }

    public function test_invalid_embedding_timeout_is_rejected_without_provider_or_database_calls(): void
    {
        config(['chatbot-rag.semantic_search.embedding_timeout_seconds' => 61]);
        $guard = Mockery::mock(RagRuntimeConnectionGuard::class);
        $guard->shouldReceive('connection')->never();
        $this->app->instance(RagRuntimeConnectionGuard::class, $guard);
        $client = Mockery::mock(GeminiEmbeddingClient::class);
        $client->shouldReceive('generate')->never();
        $this->app->instance(GeminiEmbeddingClient::class, $client);

        $this->expectException(InvalidArgumentException::class);
        app(RagSemanticVectorSearchService::class)->search('bounded timeout query');
    }

    public function test_currently_eligible_sqlite_candidates_survive_and_supabase_facts_are_removed(): void
    {
        $property = $this->publicProperty();
        $candidate = $this->candidate('property', $property->id) + [
            'price' => 1,
            'availability' => 'sold',
            'content' => 'stale Supabase content',
        ];

        $results = app(RagCandidateRevalidationService::class)->filterEligible([$candidate]);

        $this->assertCount(1, $results);
        $this->assertSame('property:'.$property->id, $results[0]['document_key']);
        $this->assertArrayNotHasKey('price', $results[0]);
        $this->assertArrayNotHasKey('availability', $results[0]);
        $this->assertArrayNotHasKey('content', $results[0]);
    }

    public function test_evaluation_revalidation_assigns_reasons_and_eligible_ranks_without_exposing_private_sources(): void
    {
        $property = $this->publicProperty();
        $valid = $this->candidate('property', $property->id);
        $wrongIdentity = $valid;
        $wrongIdentity['document_type'] = 'project';
        $invalidHash = $valid;
        $invalidHash['content_hash'] = 'bad-hash';
        $missing = $this->candidate('property', 999999);
        $stale = $valid;
        $stale['content_hash'] = str_repeat('0', 64);
        $ranked = [
            ['raw_rank' => 10],
            $wrongIdentity + ['raw_rank' => 11],
            $invalidHash + ['raw_rank' => 12],
            $missing + ['raw_rank' => 13],
            $stale + ['raw_rank' => 14],
            $valid + ['raw_rank' => 15],
            $valid + ['raw_rank' => 16],
        ];

        $decisions = app(RagCandidateRevalidationService::class)->evaluateCandidates($ranked);

        $this->assertSame([
            'invalid_candidate',
            'source_identity_mismatch',
            'invalid_content_hash',
            'no_current_public_document',
            'stale_content_hash',
            'eligible',
            'duplicate_source',
        ], array_column($decisions, 'rejection_reason_code'));
        $this->assertSame([10, 11, 12, 13, 14, 15, 16], array_column($decisions, 'raw_rank'));
        $this->assertSame([null, null, null, null, null, 1, null], array_column($decisions, 'eligible_rank'));
        $this->assertSame([null, null, null, null, null, $valid['content_hash'], null], array_column($decisions, 'current_source_hash'));

        $productionResults = app(RagCandidateRevalidationService::class)->filterEligible([$valid]);
        $this->assertSame([[
            'document_key' => $valid['document_key'],
            'document_type' => 'property',
            'source_type' => 'property',
            'source_id' => $property->id,
            'similarity' => 0.8,
        ]], $productionResults);
    }

    public function test_search_public_knowledge_returns_deduplicated_current_sqlite_evidence_for_cross_language_query(): void
    {
        $property = $this->publicProperty();
        $property->update([
            'description' => 'Appartement lumineux avec un grand jardin dans une résidence calme.',
            'price' => 777777,
        ]);
        $currentDocument = app(PublicKnowledgeDocumentBuilder::class)->buildForCandidate('property:'.$property->id);
        $query = 'أبحث عن منزل هادئ مع حديقة واسعة';
        $candidate = $this->candidate('property', $property->id) + [
            'price' => 1,
            'availability' => 'sold',
            'content' => 'stale Supabase content must never be returned',
        ];
        $search = Mockery::mock(RagSemanticVectorSearchService::class);
        $search->shouldReceive('search')->once()->with($query, 3)->andReturn([$candidate, $candidate]);
        $this->app->instance(RagSemanticVectorSearchService::class, $search);

        $response = json_decode((string) (new SearchPublicKnowledge)->handle(new Request([
            'query' => $query,
            'limit' => 3,
        ])), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('ok', $response['status']);
        $this->assertSame(1, $response['result_count']);
        $this->assertSame('property:'.$property->id, $response['evidence'][0]['document_key']);
        $this->assertSame('property', $response['evidence'][0]['document_type']);
        $this->assertSame($currentDocument['content'], $response['evidence'][0]['content']);
        $this->assertStringContainsString('grand jardin', $response['evidence'][0]['content']);
        $this->assertStringNotContainsString('777777', $response['evidence'][0]['content']);
        $this->assertStringNotContainsString('stale Supabase content', (string) json_encode($response));
        $this->assertArrayNotHasKey('price', $response['evidence'][0]);
        $this->assertArrayNotHasKey('availability', $response['evidence'][0]);
    }

    public function test_search_public_knowledge_drops_sources_that_are_no_longer_public(): void
    {
        $property = $this->publicProperty();
        $candidate = $this->candidate('property', $property->id);
        $property->update(['property_status_id' => PropertyStatus::factory()->sold()->create()->id]);
        $search = Mockery::mock(RagSemanticVectorSearchService::class);
        $search->shouldReceive('search')->once()->andReturn([$candidate]);
        $this->app->instance(RagSemanticVectorSearchService::class, $search);

        $response = json_decode((string) (new SearchPublicKnowledge)->handle(new Request([
            'query' => 'apartment currently for sale',
        ])), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('no_current_public_evidence', $response['status']);
        $this->assertSame([], $response['evidence']);
    }

    public function test_search_public_knowledge_failure_is_sanitized_and_exposes_sql_fallback(): void
    {
        $property = $this->publicProperty();
        $search = Mockery::mock(RagSemanticVectorSearchService::class);
        $search->shouldReceive('search')->once()->andThrow(new \RuntimeException('secret credential and provider response'));
        $this->app->instance(RagSemanticVectorSearchService::class, $search);

        $response = json_decode((string) (new SearchPublicKnowledge)->handle(new Request([
            'query' => 'a project with a quiet garden',
        ])), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('semantic_search_unavailable', $response['status']);
        $this->assertStringContainsString('SQL tools', $response['instruction']);
        $this->assertStringNotContainsString('secret credential', (string) json_encode($response));

        $sqlResponse = json_decode((string) (new SearchAvailableProperties)->handle(new Request([
            'search' => $property->reference,
        ])), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(1, $sqlResponse['result_count']);
        $this->assertSame($property->reference, $sqlResponse['properties'][0]['reference']);
    }

    public function test_search_public_knowledge_rejects_an_unknown_or_deleted_source(): void
    {
        $search = Mockery::mock(RagSemanticVectorSearchService::class);
        $search->shouldReceive('search')->once()->andReturn([[
            'document_key' => 'property:999999',
            'document_type' => 'property',
            'source_type' => 'property',
            'source_id' => 999999,
            'similarity' => 0.9,
            'content_hash' => str_repeat('a', 64),
        ]]);
        $this->app->instance(RagSemanticVectorSearchService::class, $search);

        $response = json_decode((string) (new SearchPublicKnowledge)->handle(new Request([
            'query' => 'a house with a garden',
        ])), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('no_current_public_evidence', $response['status']);
        $this->assertSame([], $response['evidence']);
    }

    public function test_unpublished_project_and_phase_candidates_are_rejected(): void
    {
        $property = $this->publicProperty();
        $project = $property->phase->project;
        $phase = $property->phase;
        $project->update(['is_published' => false]);

        $results = app(RagCandidateRevalidationService::class)->filterEligible([
            $this->candidate('project', $project->id),
            $this->candidate('phase', $phase->id),
        ]);

        $this->assertSame([], $results);
    }

    public function test_unavailable_or_unpublished_property_candidates_are_rejected(): void
    {
        $property = $this->publicProperty();
        $candidate = $this->candidate('property', $property->id);
        $property->update(['property_status_id' => PropertyStatus::factory()->sold()->create()->id]);
        $this->assertSame([], app(RagCandidateRevalidationService::class)->filterEligible([$candidate]));

        $property->update(['property_status_id' => $this->available->id, 'is_published' => false]);
        $this->assertSame([], app(RagCandidateRevalidationService::class)->filterEligible([$candidate]));
    }

    public function test_malformed_or_stale_supabase_identifiers_cannot_override_sqlite_eligibility(): void
    {
        $property = $this->publicProperty();
        $candidate = $this->candidate('property', $property->id);
        $property->update(['is_published' => false]);
        $mismatchedSource = $candidate;
        $mismatchedSource['source_id'] = $property->id + 50;
        $malformed = $candidate;
        $malformed['document_key'] = 'property:0';

        $this->assertSame([], app(RagCandidateRevalidationService::class)->filterEligible([
            $candidate,
            $mismatchedSource,
            $malformed,
        ]));
    }

    public function test_changed_but_still_published_sqlite_document_rejects_stale_candidate(): void
    {
        $property = $this->publicProperty();
        $candidate = $this->candidate('property', $property->id);
        $property->update(['description' => 'A changed public description']);

        $this->assertSame([], app(RagCandidateRevalidationService::class)->filterEligible([$candidate]));
    }

    public function test_published_project_and_phase_candidates_are_accepted_from_sqlite(): void
    {
        $property = $this->publicProperty();
        $project = $property->phase->project;

        $results = app(RagCandidateRevalidationService::class)->filterEligible([
            $this->candidate('project', $project->id),
            $this->candidate('phase', $property->phase->id),
        ]);

        $this->assertSame(['project:'.$project->id, 'phase:'.$property->phase->id], array_column($results, 'document_key'));
    }

    public function test_search_command_does_not_echo_a_question_or_provider_error(): void
    {
        config([
            'database.connections.pgsql_rag_runtime.host' => '',
            'database.connections.pgsql_rag_runtime.database' => '',
            'database.connections.pgsql_rag_runtime.username' => '',
            'database.connections.pgsql_rag_runtime.password' => '',
        ]);

        $command = app(ChatbotRagSearch::class);
        $command->setLaravel($this->app);
        $outputBuffer = new BufferedOutput;
        $exitCode = $command->run(new ArrayInput(['question' => 'RAW_QUERY_SECRET'], $command->getDefinition()), $outputBuffer);
        $output = $outputBuffer->fetch();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('RAG_RUNTIME_DB_HOST', $output);
        $this->assertStringNotContainsString('RAW_QUERY_SECRET', $output);
        $this->assertStringNotContainsString('PROVIDER_RESPONSE_SECRET', $output);
    }

    private function bindSearchDependencies(Connection $connection): void
    {
        $guard = Mockery::mock(RagRuntimeConnectionGuard::class);
        $guard->shouldReceive('connection')->once()->andReturn($connection);
        $this->app->instance(RagRuntimeConnectionGuard::class, $guard);
    }

    private function activeProfile(): object
    {
        return (object) [
            'profile_key' => 'gemini-embedding-2-text-v1-1536',
            'provider' => 'gemini',
            'model' => 'gemini-embedding-2',
            'model_version' => 'stable',
            'dimensions' => 1536,
            'distance_metric' => 'cosine',
            'input_format_version' => 'gemini-embedding-2-text-v1',
            'query_format_version' => 'gemini-embedding-2-query-v1',
            'document_format_version' => 'gemini-embedding-2-document-v1',
            'status' => 'active',
        ];
    }

    /** @return array<string, mixed> */
    private function candidate(string $type, int $id): array
    {
        $document = app(PublicKnowledgeDocumentBuilder::class)->buildForCandidate($type.':'.$id);

        return [
            'document_key' => $type.':'.$id,
            'document_type' => $type,
            'source_type' => $type,
            'source_id' => $id,
            'similarity' => 0.8,
            'content_hash' => $document['content_hash'] ?? str_repeat('c', 64),
        ];
    }

    private function publicProperty(): Property
    {
        $project = Project::factory()->create([
            'status' => true,
            'is_published' => true,
            'published_at' => null,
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
        ]);
    }
}
