<?php

namespace App\Ai\Tools;

use App\Services\Chatbot\PublicPhaseSearchService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class SearchPublishedPhases implements Tool
{
    public function description(): Stringable|string
    {
        return 'Search the CRM for phases currently published on the public portal. '
            .'Use it for phase names, references, descriptions, project references or cities. Use exact filters for exact phase/city matches. '
            .'Returns only public phase and project context.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Search phase name, reference or description, and parent project name/reference/city.'),
            'exact_reference' => $schema->string()->description('Match a phase reference exactly.'),
            'project_reference' => $schema->string()->description('Match the parent project reference exactly.'),
            'exact_city' => $schema->string()->description('Use the canonical city spelling from the live CRM vocabulary in the assistant instructions; translate the visitor meaning across Arabic, Darija, French, English, typos, or transliteration before exact matching.'),
            'city' => $schema->string()->description('Partial text match against the parent project city.'),
            'limit' => $schema->integer()->min(1)->max(5)->description('Maximum number of phases to return (1 to 5).'),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        try {
            $service = app(PublicPhaseSearchService::class);
            $criteria = $service->validateCriteria($request->all());
            $phases = $service->search($criteria);
        } catch (ValidationException $exception) {
            return $this->encode([
                'error' => 'invalid_criteria',
                'messages' => $exception->errors(),
                'criteria' => [],
                'result_count' => 0,
                'phases' => [],
            ]);
        }

        return $this->encode([
            'criteria' => $criteria,
            'result_count' => count($phases),
            'phases' => $phases,
        ]);
    }

    /** @param array<string, mixed> $data */
    private function encode(array $data): string
    {
        return json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRETTY_PRINT,
        ) ?: '{"error":"encoding_failed","result_count":0,"phases":[]}';
    }
}
