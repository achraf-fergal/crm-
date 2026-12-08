<?php

namespace App\Ai\Tools;

use App\Services\Chatbot\ChatbotTurnDiagnostics;
use App\Services\Chatbot\Rag\RagCandidateRevalidationService;
use App\Services\Chatbot\Rag\RagSemanticVectorSearchService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Throwable;

class SearchPublicKnowledge implements Tool
{
    public function description(): Stringable|string
    {
        return 'Find public CRM descriptions by meaning, synonyms, paraphrases, or cross-language wording. '
            .'Returns only matching project, phase, and property text revalidated from current SQLite data. '
            .'Use SQL tools separately for price, availability, status, exact numeric filters, and exact references.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()
                ->description('A natural-language description of the visitor’s semantic preference or topic. May be in Arabic, French, English, or another supported language.')
                ->required(),
            'limit' => $schema->integer()
                ->min(1)
                ->max(5)
                ->description('Maximum number of public evidence items to return (1 to 5).'),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        try {
            $input = Validator::make($request->all(), [
                'query' => ['required', 'string', 'max:4000'],
                'limit' => ['nullable', 'integer', 'min:1', 'max:5'],
            ])->validate();
        } catch (ValidationException $exception) {
            return $this->encode([
                'status' => 'invalid_request',
                'result_count' => 0,
                'evidence' => [],
                'messages' => $exception->errors(),
            ]);
        }

        $query = trim($input['query']);
        if ($query === '') {
            return $this->encode([
                'status' => 'invalid_request',
                'result_count' => 0,
                'evidence' => [],
                'messages' => ['query' => ['A natural-language query is required.']],
            ]);
        }

        $configuredLimit = (int) config('chatbot-rag.semantic_search.top_k', 5);
        $limit = (int) ($input['limit'] ?? min(5, $configuredLimit));

        try {
            $candidates = app(RagSemanticVectorSearchService::class)->search($query, $limit);
            $evidence = app(RagCandidateRevalidationService::class)->filterEligibleWithEvidence($candidates);
        } catch (Throwable $exception) {
            app(ChatbotTurnDiagnostics::class)->record('search_public_knowledge', [
                'status' => 'semantic_search_unavailable',
                'exception_class' => $exception::class,
            ]);
            Log::warning('Public semantic knowledge search failed.', ['exception' => $exception::class]);

            return $this->encode([
                'status' => 'semantic_search_unavailable',
                'result_count' => 0,
                'evidence' => [],
                'instruction' => 'Continue with the SQL tools for exact CRM criteria. Do not conclude that no matches exist only because semantic search is unavailable.',
            ]);
        }

        $status = $evidence === [] ? 'no_current_public_evidence' : 'ok';
        app(ChatbotTurnDiagnostics::class)->record('search_public_knowledge', [
            'status' => $status,
            'result_count' => count($evidence),
        ]);

        return $this->encode([
            'status' => $status,
            'result_count' => count($evidence),
            'evidence' => $evidence,
        ]);
    }

    /** @param array<string, mixed> $data */
    private function encode(array $data): string
    {
        return json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRETTY_PRINT,
        ) ?: '{"status":"encoding_failed","result_count":0,"evidence":[]}';
    }
}
