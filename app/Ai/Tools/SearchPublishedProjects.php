<?php

namespace App\Ai\Tools;

use App\Services\Chatbot\PublicProjectSearchService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class SearchPublishedProjects implements Tool
{
    public function description(): Stringable|string
    {
        return 'Search the CRM for projects currently published on the public portal. '
            .'Use it for project names, references, locations and registered descriptions. Use exact filters for exact reference/city matches. '
            .'The availability count reports currently published and available properties; zero means none are currently available.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Search project name, reference, address or description.'),
            'city' => $schema->string()->description('Partial text match against the project city.'),
            'reference' => $schema->string()->description('Partial text match against project references.'),
            'exact_reference' => $schema->string()->description('Match a project reference exactly.'),
            'exact_city' => $schema->string()->description('Use the canonical city spelling from the live CRM vocabulary in the assistant instructions; translate the visitor meaning across Arabic, Darija, French, English, typos, or transliteration before exact matching.'),
            'limit' => $schema->integer()->min(1)->max(5)->description('Maximum number of projects to return (1 to 5).'),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        try {
            $service = app(PublicProjectSearchService::class);
            $criteria = $service->validateCriteria($request->all());
            $projects = $service->search($criteria);
        } catch (ValidationException $exception) {
            return $this->encode([
                'error' => 'invalid_criteria',
                'messages' => $exception->errors(),
                'criteria' => [],
                'result_count' => 0,
                'projects' => [],
            ]);
        }

        return $this->encode([
            'criteria' => $criteria,
            'result_count' => count($projects),
            'projects' => $projects,
        ]);
    }

    /** @param array<string, mixed> $data */
    private function encode(array $data): string
    {
        return json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRETTY_PRINT,
        ) ?: '{"error":"encoding_failed","result_count":0,"projects":[]}';
    }
}
