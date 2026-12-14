<?php

namespace App\Ai\Tools;

use App\Services\Chatbot\PublicPropertySearchService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class SearchAvailableProperties implements Tool
{
    public function description(): Stringable|string
    {
        return 'Search the CRM for properties that are publicly published and currently available. '
            .'Use it for verified property prices, location, type, surface, rooms, bathrooms, balcony, '
            .'terrace and other registered characteristics. Use exact reference/project/city filters for exact matches. '
            .'Common Arabic, French, and English apartment/house type names are normalized to CRM types. '
            .'If a requested type has no matches, one separate search without the type may return alternatives; '
            .'these do not match the requested type. '
            .'Returns public details and a public page link when safely resolvable.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Free-text search across property and published project information.'),
            'reference' => $schema->string()->description('Match a property reference exactly.'),
            'project_reference' => $schema->string()->description('Match the associated project reference exactly.'),
            'exact_city' => $schema->string()->description('Use the canonical city spelling from the live CRM vocabulary in the assistant instructions; translate the visitor meaning across Arabic, Darija, French, English, typos, or transliteration before exact matching.'),
            'city' => $schema->string()->description('Partial text match against the associated project city.'),
            'property_type' => $schema->string()->description('Interpret the requested type across Arabic, Moroccan Darija, French, English, typos, and transliteration. Use its canonical CRM type from the live vocabulary in the assistant instructions; alternatives are returned separately.'),
            'min_price' => $schema->number()->min(0)->description('Minimum listed price, inclusive.'),
            'max_price' => $schema->number()->min(0)->description('Maximum listed price, inclusive.'),
            'min_surface' => $schema->number()->min(0)->description('Minimum habitable surface in square metres, inclusive.'),
            'max_surface' => $schema->number()->min(0)->description('Maximum habitable surface in square metres, inclusive.'),
            'bedrooms' => $schema->integer()->min(0)->max(30)->description('Exact bedroom count from the CRM field “Nombre de chambres”.'),
            'bathrooms' => $schema->integer()->min(0)->max(20)->description('Exact bathroom count from the CRM field “Nombre de salles de bain”.'),
            'balcony' => $schema->boolean()->description('Whether the CRM field “Balcon” is true or false.'),
            'min_terrace_surface' => $schema->number()->min(0)->description('Minimum terrace surface in square metres.'),
            'attribute_filters' => $schema->array()->items($schema->object([
                'code' => $schema->string()->description('Stable attribute column_key supplied by the assistant definition list.'),
                'operator' => $schema->string()->description('Permitted operator for that attribute type.'),
                'value' => $schema->union(['string', 'number', 'boolean', 'array'])->description('A scalar exact value, or a scalar array only with the in operator for Select attributes; the CRM validates every value.'),
            ]))->description('Optional exact SQL filters for approved public attributes. Never invent keys.'),
            'limit' => $schema->integer()->min(1)->max(5)->description('Maximum number of results to return (1 to 5).'),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        try {
            $service = app(PublicPropertySearchService::class);
            $result = $service->searchWithTypeFallback($request->all());
        } catch (ValidationException $exception) {
            return $this->encode([
                'error' => 'invalid_criteria',
                'messages' => $exception->errors(),
                'criteria' => [],
                'result_count' => 0,
                'properties' => [],
                'alternative_types_search' => null,
            ]);
        }

        return $this->encode($result);
    }

    /** @param array<string, mixed> $data */
    private function encode(array $data): string
    {
        return json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRETTY_PRINT,
        ) ?: '{"error":"encoding_failed","result_count":0,"properties":[]}';
    }
}
