<?php

namespace Tests\Feature\Chatbot;

use App\Ai\Agents\PublicRealEstateAssistant;
use App\Ai\Tools\SearchAvailableProperties;
use Laravel\Ai\Contracts\Tool;
use Tests\TestCase;

class PublicRealEstateAssistantTest extends TestCase
{
    public function test_agent_registers_only_the_approved_read_only_crm_tool(): void
    {
        $tools = iterator_to_array((new PublicRealEstateAssistant)->tools());

        $this->assertCount(1, $tools);
        $this->assertInstanceOf(SearchAvailableProperties::class, $tools[0]);
        $this->assertInstanceOf(Tool::class, $tools[0]);
        $this->assertSame([], array_filter($tools, fn ($tool): bool => ! $tool instanceof SearchAvailableProperties));
    }

    public function test_agent_instructions_enforce_french_crm_only_read_only_behavior(): void
    {
        $instructions = (string) (new PublicRealEstateAssistant)->instructions();

        foreach ([
            'français', 'seule source de faits', 'SearchAvailableProperties',
            "N'invente jamais", "N'accède jamais", 'Tu ne crées pas', 'Tu ne crées et ne soumets',
            'formulaires', 'Refuse poliment',
        ] as $required) {
            $this->assertStringContainsString($required, $instructions);
        }
    }

    public function test_agent_can_be_exercised_with_the_sdk_fake_without_provider_calls(): void
    {
        PublicRealEstateAssistant::fake(['Réponse simulée.']);

        $response = (new PublicRealEstateAssistant)->prompt('Cherche un appartement disponible à Nice.');

        $this->assertSame('Réponse simulée.', $response->text);
        PublicRealEstateAssistant::assertPromptedTimes(1);
    }
}
