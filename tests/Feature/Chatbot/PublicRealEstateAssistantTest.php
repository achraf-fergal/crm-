<?php

namespace Tests\Feature\Chatbot;

use App\Ai\Agents\PublicRealEstateAssistant;
use App\Ai\Tools\SearchAvailableProperties;
use App\Ai\Tools\SearchPublicKnowledge;
use App\Ai\Tools\SearchPublishedPhases;
use App\Ai\Tools\SearchPublishedProjects;
use App\Models\PropertyAttribute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Contracts\Tool;
use Tests\TestCase;

class PublicRealEstateAssistantTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_registers_approved_read_only_crm_tools(): void
    {
        $tools = iterator_to_array((new PublicRealEstateAssistant)->tools());
        $classes = array_map(fn ($tool): string => $tool::class, $tools);

        $this->assertCount(4, $tools);
        $this->assertContains(SearchAvailableProperties::class, $classes);
        $this->assertContains(SearchPublishedProjects::class, $classes);
        $this->assertContains(SearchPublishedPhases::class, $classes);
        $this->assertContains(SearchPublicKnowledge::class, $classes);
        $this->assertSame([], array_filter($tools, fn ($tool): bool => ! $tool instanceof Tool));
    }

    public function test_agent_instructions_follow_visitor_language_and_preserve_crm_only_read_only_behavior(): void
    {
        $instructions = (string) (new PublicRealEstateAssistant)->instructions();

        foreach ([
            'The latest visitor message determines the current answer language', 'regardless of older conversation history or retrieved CRM content', 'unless the visitor explicitly asks for another language',
            'Use clear, natural, professional, and welcoming language without mixing languages unnecessarily',
            'When a visitor challenges a previous availability or location answer, run a fresh relevant SQL search',
            'zero results for one property type does not mean there are no properties or projects in the city',
            'alternative_types_search', 'Never present alternative property types as matching the',
            'returned CRM `property_type` values',
            'Never claim the CRM changed over time without historical evidence',

            'SearchPublishedProjects', 'SearchPublishedPhases', 'SearchPublicKnowledge',
            'Use the existing SQL CRM tools for price', 'availability', 'mixed descriptive and exact requests',
            'SQL verification is mandatory', 'For exact references and project or phase identifiers',
            'recognized Arabic, French, and English aliases',
            'unknown city terms remain exact and are never fuzzy-matched',
            'never translate references or numerical criteria',
            'exact property reference use `reference`', 'project or phase references use `exact_reference`',
            'exact city use `exact_city`', 'remain partial text matches',
            'SQL criteria always take precedence over semantic similarity', 'semantic search is unavailable',
            'Semantic results are nearest candidates, not guaranteed answers',
            'state only facts explicitly supported', 'the CRM does not specify it',
            'A similarity score only ranks candidates', 'never proves an exact or structured criterion',
            'natural-language property preferences and qualities',
            'bedrooms, bathrooms, balcony',
            'ne signifie pas qu\'il possède des biens', "N'invente jamais", "N'accède jamais",
            'Tu ne crées pas', 'Tu ne crées et ne soumets', 'formulaires', 'Refuse poliment',
        ] as $required) {
            $this->assertStringContainsString($required, $instructions);
        }

        $this->assertStringNotContainsString('Réponds toujours en français', $instructions);
        $this->assertSame(1, substr_count($instructions, 'The latest visitor message determines the current answer language'));
        $this->assertStringNotContainsString("LANGUE\n", $instructions);
    }

    public function test_agent_receives_approved_attribute_meanings_and_filter_operations(): void
    {
        PropertyAttribute::create([
            'column_key' => 'near_sea', 'column_name' => 'Near the sea',
            'description' => 'A short walk from the coastline.', 'aliases' => ['près de la mer', 'بالقرب من البحر'],
            'data_type' => 'boolean', 'is_active' => true, 'is_public' => true, 'is_filterable' => true,
            'is_semantic' => true, 'is_chatbot_visible' => true, 'status' => 'approved',
        ]);

        $instructions = (string) (new PublicRealEstateAssistant)->instructions();

        $this->assertStringContainsString('near_sea', $instructions);
        $this->assertStringContainsString('A short walk from the coastline.', $instructions);
        $this->assertStringContainsString('près de la mer', $instructions);
        $this->assertStringContainsString('"permitted_filter_operations":["equals","not_equals"]', $instructions);
    }

    public function test_agent_lists_filter_operations_by_attribute_type_only(): void
    {
        foreach ([
            ['surface_rank', 'integer', '["equals","not_equals","greater_than","greater_than_or_equal","less_than","less_than_or_equal"]'],
            ['description_code', 'text', '["equals","not_equals","contains"]'],
            ['heat_code', 'select', '["equals","not_equals","in"]'],
        ] as [$key, $type, $operations]) {
            PropertyAttribute::create([
                'column_key' => $key, 'column_name' => $key, 'aliases' => [], 'description' => 'Public filter.',
                'data_type' => $type, 'is_active' => true, 'is_public' => true, 'is_filterable' => true,
                'is_semantic' => false, 'is_chatbot_visible' => true, 'status' => 'approved',
            ]);
        }
        PropertyAttribute::create([
            'column_key' => 'display_only', 'column_name' => 'Display only', 'aliases' => [],
            'description' => 'Not available as filter.', 'data_type' => 'text', 'is_active' => true,
            'is_public' => true, 'is_filterable' => false, 'is_chatbot_visible' => true,
            'is_semantic' => false, 'status' => 'approved',
        ]);

        $instructions = (string) (new PublicRealEstateAssistant)->instructions();
        foreach (['surface_rank', 'description_code', 'heat_code'] as $key) {
            $this->assertStringContainsString($key, $instructions);
        }
        foreach ([
            '["equals","not_equals","greater_than","greater_than_or_equal","less_than","less_than_or_equal"]',
            '["equals","not_equals","contains"]',
            '["equals","not_equals","in"]',
        ] as $operations) {
            $this->assertStringContainsString('"permitted_filter_operations":'.$operations, $instructions);
        }
        $this->assertStringNotContainsString('display_only', $instructions);
    }

    public function test_agent_catalog_includes_unit_and_select_options_and_excludes_technical_fields(): void
    {
        PropertyAttribute::create([
            'column_key' => 'terrace_size', 'column_name' => 'Terrace size',
            'description' => 'Private terrace surface.', 'aliases' => ['سطح التراس'],
            'data_type' => 'decimal', 'unit' => 'm²',
            'is_active' => true, 'is_public' => true, 'is_filterable' => true,
            'is_chatbot_visible' => true, 'status' => 'approved',
        ]);
        $select = PropertyAttribute::create([
            'column_key' => 'pool_kind', 'column_name' => 'Pool kind',
            'description' => 'Type of pool.', 'aliases' => ['نوع المسبح'],
            'data_type' => 'select', 'unit' => null,
            'is_active' => true, 'is_public' => true, 'is_filterable' => true,
            'is_chatbot_visible' => true, 'status' => 'approved',
        ]);
        $select->options()->create(['option_value' => 'private', 'option_label' => 'Privée', 'is_active' => true]);
        $select->options()->create(['option_value' => 'archived', 'option_label' => 'Archivée', 'is_active' => false]);

        PropertyAttribute::create([
            'column_key' => 'id_gesimo', 'column_name' => 'Internal technical ID',
            'description' => 'Technical field.', 'aliases' => [],
            'data_type' => 'text', 'is_active' => true, 'is_public' => true,
            'is_filterable' => true, 'is_chatbot_visible' => true, 'status' => 'approved',
        ]);

        $instructions = (string) (new PublicRealEstateAssistant)->instructions();

        $this->assertStringContainsString('"unit":"m²"', $instructions);
        $this->assertStringContainsString('"select_options":[{"value":"private","label":"Privée"}]', $instructions);
        $this->assertStringNotContainsString('archived', $instructions);
        $this->assertStringNotContainsString('id_gesimo', $instructions);
    }

    public function test_agent_can_be_exercised_with_the_sdk_fake_without_provider_calls(): void
    {
        PublicRealEstateAssistant::fake(['Réponse simulée.']);

        $response = (new PublicRealEstateAssistant)->prompt(
            'Cherche un appartement disponible à Nice.'
        );

        $this->assertSame('Réponse simulée.', $response->text);
        PublicRealEstateAssistant::assertPromptedTimes(1);
    }

    public function test_agent_does_not_receive_non_public_attribute_vocabulary(): void
    {
        PropertyAttribute::create([
            'column_key' => 'internal_garden_note', 'column_name' => 'Internal garden note',
            'description' => 'Confidential landscaping details.', 'aliases' => ['private planting'],
            'data_type' => 'text', 'is_active' => true, 'is_public' => false,
            'is_filterable' => true, 'is_semantic' => false, 'is_chatbot_visible' => true,
            'status' => 'approved',
        ]);

        $instructions = (string) (new PublicRealEstateAssistant)->instructions();

        $this->assertStringNotContainsString('internal_garden_note', $instructions);
        $this->assertStringNotContainsString('Confidential landscaping details.', $instructions);
        $this->assertStringNotContainsString('private planting', $instructions);
    }

    public function test_agent_messages_ignore_invalid_roles_and_non_string_content(): void
    {
        session(['public_chatbot.history' => [
            ['role' => 'user', 'content' => 'Texte valide'],
            ['role' => 'tool', 'content' => 'Rôle invalide'],
            ['role' => 'assistant', 'content' => ['contenu' => 'invalide']],
            ['role' => 'user', 'content' => '   '],
            ['role' => 'assistant', 'content' => null],
        ]]);

        $messages = iterator_to_array((new PublicRealEstateAssistant)->messages());

        $this->assertCount(1, $messages);
        $this->assertSame('user', $messages[0]->role->value);
        $this->assertSame('Texte valide', $messages[0]->content);
    }
}
