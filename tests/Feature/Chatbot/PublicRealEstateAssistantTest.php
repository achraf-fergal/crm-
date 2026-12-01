<?php

namespace Tests\Feature\Chatbot;

use App\Ai\Agents\PublicRealEstateAssistant;
use App\Ai\Tools\SearchAvailableProperties;
use App\Ai\Tools\SearchPublishedProjects;
use Laravel\Ai\Contracts\Tool;
use Tests\TestCase;

class PublicRealEstateAssistantTest extends TestCase
{
    public function test_agent_registers_both_approved_read_only_crm_tools(): void
    {
        $tools = iterator_to_array((new PublicRealEstateAssistant)->tools());
        $classes = array_map(fn ($tool): string => $tool::class, $tools);

        $this->assertCount(2, $tools);
        $this->assertContains(SearchAvailableProperties::class, $classes);
        $this->assertContains(SearchPublishedProjects::class, $classes);
        $this->assertSame([], array_filter($tools, fn ($tool): bool => ! $tool instanceof Tool));
    }

    public function test_agent_instructions_enforce_french_crm_only_read_only_behavior(): void
    {
        $instructions = (string) (new PublicRealEstateAssistant)->instructions();

        foreach ([
            'français', 'seule source de faits', 'SearchAvailableProperties', 'SearchPublishedProjects',
            'ne signifie pas qu\'il possède des biens', "N'invente jamais", "N'accède jamais",
            'Tu ne crées pas', 'Tu ne crées et ne soumets', 'formulaires', 'Refuse poliment',
        ] as $required) {
            $this->assertStringContainsString($required, $instructions);
        }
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
