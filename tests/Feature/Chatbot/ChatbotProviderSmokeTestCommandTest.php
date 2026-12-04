<?php

namespace Tests\Feature\Chatbot;

use App\Ai\Agents\PublicRealEstateAssistant;
use App\Services\Chatbot\PublicProjectSearchService;
use App\Services\Chatbot\PublicPropertySearchService;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Responses\Data\ToolCall;
use RuntimeException;
use Tests\TestCase;

class ChatbotProviderSmokeTestCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'chatbot.ai.provider' => 'openai',
            'chatbot.ai.model' => 'test-openai-model',
            'ai.providers.openai.key' => 'test-openai-key',
            'ai.providers.gemini.key' => 'test-gemini-key',
        ]);
    }

    public function test_command_requires_live_option_before_prompting(): void
    {
        $this->artisan('chatbot:provider-smoke-test')
            ->expectsOutputToContain('--live')
            ->assertFailed();

        PublicRealEstateAssistant::assertPromptedTimes(0);
    }

    public function test_command_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('chatbot:provider-smoke-test', ['--live' => true])
            ->expectsOutputToContain('désactivée en production')
            ->assertFailed();

        PublicRealEstateAssistant::assertPromptedTimes(0);
    }

    public function test_command_validates_provider_model_and_key_without_prompting(): void
    {
        $this->artisan('chatbot:provider-smoke-test', [
            '--live' => true,
            '--provider' => 'unsupported',
        ])->expectsOutputToContain('Fournisseur non pris en charge')->assertFailed();

        config(['chatbot.ai.model' => '']);
        $this->artisan('chatbot:provider-smoke-test', ['--live' => true])
            ->expectsOutputToContain('modèle compatible')->assertFailed();

        config([
            'chatbot.ai.model' => 'test-openai-model',
            'ai.providers.openai.key' => '',
        ]);
        $this->artisan('chatbot:provider-smoke-test', ['--live' => true])
            ->expectsOutputToContain('clé API')->assertFailed();

        PublicRealEstateAssistant::assertPromptedTimes(0);
    }

    public function test_command_selects_provider_model_and_verifies_both_read_only_tools(): void
    {
        $selected = [];
        $responseIndex = 0;
        PublicRealEstateAssistant::fake(function ($prompt, $attachments, $provider, $model) use (&$selected, &$responseIndex): mixed {
            $selected[] = [$provider->name(), $model];

            return match (++$responseIndex) {
                1 => new ToolCall('property-call', 'SearchAvailableProperties', []),
                2 => 'Recherche immobilière simulée.',
                3 => new ToolCall('project-call', 'SearchPublishedProjects', []),
                4 => 'Recherche de projets simulée.',
                default => 'Réponse simulée.',
            };
        });

        $properties = \Mockery::mock(PublicPropertySearchService::class);
        $properties->shouldReceive('validateCriteria')->once()->with([])->andReturn([]);
        $properties->shouldReceive('search')->once()->with([])->andReturn([]);
        $this->app->instance(PublicPropertySearchService::class, $properties);

        $projects = \Mockery::mock(PublicProjectSearchService::class);
        $projects->shouldReceive('validateCriteria')->once()->with([])->andReturn([]);
        $projects->shouldReceive('search')->once()->with([])->andReturn([]);
        $this->app->instance(PublicProjectSearchService::class, $projects);

        $this->artisan('chatbot:provider-smoke-test', [
            '--live' => true,
            '--provider' => 'gemini',
            '--model' => 'test-gemini-model',
            '--check' => 'both',
        ])
            ->expectsOutputToContain('Fournisseur: gemini')
            ->expectsOutputToContain('SearchAvailableProperties: RÉUSSI')
            ->expectsOutputToContain('SearchPublishedProjects: RÉUSSI')
            ->assertSuccessful();

        $this->assertSame(array_fill(0, 4, ['gemini', 'test-gemini-model']), $selected);
        PublicRealEstateAssistant::assertPromptedTimes(2);
    }

    public function test_command_logs_only_safe_diagnostic_fields_when_provider_fails(): void
    {
        Log::shouldReceive('warning')
            ->once()
            ->with('Chatbot provider smoke test failed.', [
                'provider' => 'openai',
                'model' => 'test-openai-model',
                'exception' => RuntimeException::class,
            ]);
        PublicRealEstateAssistant::fake(function () {
            throw new RuntimeException('secret key, prompt, private record');
        });

        $this->artisan('chatbot:provider-smoke-test', [
            '--live' => true,
            '--check' => 'property',
        ])
            ->expectsOutputToContain('SearchAvailableProperties: ÉCHEC')
            ->assertFailed();

        PublicRealEstateAssistant::assertPromptedTimes(1);
    }
}
