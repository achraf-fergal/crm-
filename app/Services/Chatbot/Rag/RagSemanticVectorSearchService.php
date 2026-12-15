<?php

namespace App\Services\Chatbot\Rag;

use App\Services\Chatbot\ChatbotTurnDiagnostics;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class RagSemanticVectorSearchService
{
    public function __construct(
        private readonly RagRuntimeConnectionGuard $runtime,
        private readonly GeminiEmbedding2InputFormatter $formatter,
        private readonly GeminiEmbeddingClient $embeddings,
        private readonly RagEmbeddingResponseValidator $validator,
        private readonly RagEmbeddingProfileService $profiles,
    ) {}

    /**
     * Retrieve untrusted semantic candidates. Call the SQLite revalidator before using any result.
     *
     * @return array<int, array{document_key: string, document_type: string, source_type: string, source_id: int, similarity: float, content_hash: string}>
     */
    public function search(string $question, ?int $topK = null): array
    {
        $question = trim($question);
        $maximumCharacters = (int) config('chatbot-rag.semantic_search.maximum_query_characters', 4000);
        if ($question === '' || mb_strlen($question) > $maximumCharacters) {
            throw new InvalidArgumentException('The semantic search question is empty or exceeds the configured limit.');
        }

        $configuredTopK = (int) config('chatbot-rag.semantic_search.top_k', 5);
        $maximumTopK = (int) config('chatbot-rag.semantic_search.maximum_top_k', 20);
        $topK ??= $configuredTopK;
        if ($maximumTopK < 1 || $configuredTopK < 1 || $configuredTopK > $maximumTopK || $topK < 1 || $topK > $maximumTopK) {
            throw new InvalidArgumentException('The semantic search result limit is outside the configured bounds.');
        }

        $embeddingTimeout = (int) config('chatbot-rag.semantic_search.embedding_timeout_seconds', 20);
        if ($embeddingTimeout < 1 || $embeddingTimeout > 60) {
            throw new InvalidArgumentException('The semantic embedding timeout is outside the configured bounds.');
        }

        $connection = $this->runtime->connection();
        $schema = config('database.connections.pgsql_rag_runtime.schema');
        if (! is_string($schema) || ! preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $schema)) {
            throw new RagRuntimeAccessException('The RAG runtime schema is not configured safely.');
        }

        $profileKey = config('chatbot-rag.semantic_search.profile_key');
        if (! is_string($profileKey) || $profileKey !== config('chatbot-rag.gemini_embedding_2.profile_key')) {
            throw new RagRuntimeAccessException('The configured semantic search profile is incompatible.');
        }

        $profile = $connection->selectOne(
            'SELECT profile_key, provider, model, model_version, dimensions, distance_metric, input_format_version, query_format_version, document_format_version, status FROM "'.$schema.'".rag_embedding_profiles WHERE profile_key = ? AND status = ?',
            [$profileKey, 'active'],
        );
        if (! $profile) {
            throw new RagRuntimeAccessException('The validated Gemini Embedding 2 profile is unavailable to the runtime role.');
        }

        $activeProfile = [
            'profile_key' => (string) $profile->profile_key,
            'provider' => (string) $profile->provider,
            'model' => (string) $profile->model,
            'model_version' => (string) $profile->model_version,
            'dimensions' => (int) $profile->dimensions,
            'distance_metric' => (string) $profile->distance_metric,
            'input_format_version' => (string) $profile->input_format_version,
            'query_format_version' => (string) $profile->query_format_version,
            'document_format_version' => (string) $profile->document_format_version,
        ];
        try {
            $expectedProfile = $this->profiles->validateConfiguration(config('chatbot-rag.gemini_embedding_2', []));
            $validatedProfile = $this->profiles->validateConfiguration($activeProfile);
        } catch (InvalidArgumentException) {
            throw new RagRuntimeAccessException('The active embedding profile or format version is unsupported.');
        }
        if ($validatedProfile !== $expectedProfile || $activeProfile['dimensions'] !== 1536 || $activeProfile['distance_metric'] !== 'cosine') {
            throw new RagRuntimeAccessException('The active embedding profile is incompatible with exact cosine retrieval.');
        }

        $queryInput = $this->formatter->formatQuery($question, $activeProfile['query_format_version']);
        try {
            $vectors = $this->embeddings->generate([$queryInput], 1536, $activeProfile['model'], $embeddingTimeout);
            $queryVector = $this->validator->validate($vectors, 1, 1536)[0];
        } catch (Throwable $exception) {
            app(ChatbotTurnDiagnostics::class)->record('embedding', [
                'successful' => false,
                'exception_class' => $exception::class,
            ]);

            throw $exception;
        }

        app(ChatbotTurnDiagnostics::class)->record('embedding', ['successful' => true]);
        $vectorLiteral = $this->toVectorLiteral($queryVector);
        $documents = '"'.$schema.'"."public_knowledge_documents"';
        $storedEmbeddings = '"'.$schema.'"."public_knowledge_embeddings"';
        $profiles = '"'.$schema.'"."rag_embedding_profiles"';
        $distance = 'embedding.embedding OPERATOR(extensions.<=>) CAST(? AS extensions.vector)';

        try {
            $rows = $connection->select(<<<SQL
            SELECT document.document_key,
                   document.document_type,
                   document.source_type,
                   document.source_id,
                   document.content_hash,
                   1 - ({$distance}) AS similarity
            FROM {$storedEmbeddings} AS embedding
            INNER JOIN {$documents} AS document ON document.document_key = embedding.document_key
            INNER JOIN {$profiles} AS profile ON profile.profile_key = embedding.profile_key
            WHERE profile.profile_key = ?
              AND profile.status = 'active'
              AND profile.dimensions = 1536
              AND profile.distance_metric = 'cosine'
              AND embedding.status = 'indexed'
              AND embedding.embedding IS NOT NULL
              AND embedding.dimensions = profile.dimensions
              AND embedding.embedding_input_hash = document.embedding_input_hash
              AND document.is_eligible IS TRUE
              AND document.index_status = 'indexed'
              AND document.current_profile_key = profile.profile_key
            ORDER BY {$distance} ASC, document.document_key ASC
            LIMIT CAST(? AS integer)
            SQL, [$vectorLiteral, $profileKey, $vectorLiteral, $topK]);
        } catch (Throwable $exception) {
            app(ChatbotTurnDiagnostics::class)->record('supabase_retrieval', [
                'successful' => false,
                'exception_class' => $exception::class,
            ]);

            throw $exception;
        }

        app(ChatbotTurnDiagnostics::class)->record('supabase_retrieval', [
            'successful' => true,
            'candidate_count' => count($rows),
        ]);

        return array_map(static function (object $row): array {
            if (! is_numeric($row->similarity) || ! is_finite((float) $row->similarity)) {
                throw new RuntimeException('Semantic retrieval returned an invalid similarity score.');
            }

            return [
                'document_key' => (string) $row->document_key,
                'document_type' => (string) $row->document_type,
                'source_type' => (string) $row->source_type,
                'source_id' => (int) $row->source_id,
                'similarity' => (float) $row->similarity,
                'content_hash' => (string) $row->content_hash,
            ];
        }, $rows);
    }

    /** @param array<int, int|float> $vector */
    private function toVectorLiteral(array $vector): string
    {
        $values = [];
        foreach ($vector as $value) {
            if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value)) {
                throw new InvalidArgumentException('The query embedding contains an invalid vector value.');
            }
            $values[] = sprintf('%.17g', (float) $value);
        }

        return '['.implode(',', $values).']';
    }
}
