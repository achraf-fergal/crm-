<?php

namespace Tests\Feature\Chatbot;

use App\Ai\Agents\PublicRealEstateAssistant;
use App\Services\Chatbot\PublicPropertySearchService;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response as HttpResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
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

    public function test_text_check_uses_no_crm_tools_and_reports_a_fake_text_response(): void
    {
        PublicRealEstateAssistant::fake(function ($prompt, $attachments, $provider, $model): string {
            return 'READY';
        });

        $this->artisan('chatbot:provider-smoke-test', [
            '--live' => true,
            '--provider' => 'gemini',
            '--model' => 'test-gemini-model',
            '--check' => 'text',
        ])
            ->expectsOutputToContain('Provider response received: yes')
            ->expectsOutputToContain('Requested tools: none')
            ->expectsOutputToContain('Expected tool selected: not applicable')
            ->expectsOutputToContain('Final response present: yes')
            ->assertSuccessful();

        PublicRealEstateAssistant::assertPromptedTimes(1);
        PublicRealEstateAssistant::assertPrompted(fn ($prompt): bool => $prompt->tools === []);
    }

    public function test_text_check_fails_when_the_provider_returns_no_text(): void
    {
        PublicRealEstateAssistant::fake(['']);

        $this->artisan('chatbot:provider-smoke-test', [
            '--live' => true,
            '--check' => 'text',
        ])
            ->expectsOutputToContain('Final response present: no')
            ->expectsOutputToContain('provider returned no text')
            ->assertFailed();
    }

    public function test_property_check_requires_expected_tool_success_and_final_response(): void
    {
        PublicRealEstateAssistant::fake([
            new ToolCall('property-call', 'SearchAvailableProperties', []),
            'Recherche immobilière simulée.',
        ]);

        $properties = \Mockery::mock(PublicPropertySearchService::class);
        $properties->shouldReceive('validateCriteria')->once()->with([])->andReturn([]);
        $properties->shouldReceive('search')->once()->with([])->andReturn([]);
        $this->app->instance(PublicPropertySearchService::class, $properties);

        $this->artisan('chatbot:provider-smoke-test', [
            '--live' => true,
            '--provider' => 'gemini',
            '--model' => 'test-gemini-model',
            '--check' => 'property',
        ])
            ->expectsOutputToContain('Requested tools: SearchAvailableProperties')
            ->expectsOutputToContain('Expected tool selected: yes')
            ->expectsOutputToContain('Expected tool result: success')
            ->expectsOutputToContain('Final response present: yes')
            ->assertSuccessful();

        PublicRealEstateAssistant::assertPromptedTimes(1);
    }

    public function test_property_check_reports_missing_tool_selection(): void
    {
        PublicRealEstateAssistant::fake(['No tool selected.']);

        $this->artisan('chatbot:provider-smoke-test', [
            '--live' => true,
            '--check' => 'property',
        ])
            ->expectsOutputToContain('Expected tool selected: no')
            ->expectsOutputToContain('Expected tool result: not run')
            ->expectsOutputToContain('provider response did not select the expected CRM tool')
            ->assertFailed();
    }

    public function test_property_check_reports_tool_execution_failure_without_exposing_exception(): void
    {
        PublicRealEstateAssistant::fake([
            new ToolCall('property-call', 'SearchAvailableProperties', []),
            'La recherche est temporairement indisponible.',
        ]);

        $properties = \Mockery::mock(PublicPropertySearchService::class);
        $properties->shouldReceive('validateCriteria')->andReturn([]);
        $properties->shouldReceive('search')->andThrow(new RuntimeException('private customer record'));
        $this->app->instance(PublicPropertySearchService::class, $properties);
        Log::shouldReceive('warning')->once()->with('Chatbot provider smoke test failed.', \Mockery::on(
            fn (array $context): bool => ! str_contains(json_encode($context), 'private customer record'),
        ));

        $exitCode = Artisan::call('chatbot:provider-smoke-test', [
            '--live' => true,
            '--check' => 'property',
        ]);
        $output = Artisan::output();
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Expected tool selected: yes', $output);
        $this->assertStringContainsString(
            'Safe failure reason: expected CRM tool execution failed',
            $output
        );

        $this->assertStringContainsString(
            'Tool failure exception classes: RuntimeException',
            $output
        );
        $this->assertStringContainsString('Expected tool result: failure', $output);
        $this->assertStringNotContainsString('private customer record', $output);
    }

    public function test_property_check_fails_if_the_tool_succeeds_but_final_text_is_missing(): void
    {
        PublicRealEstateAssistant::fake([
            new ToolCall('property-call', 'SearchAvailableProperties', []),
            '',
        ]);

        $properties = \Mockery::mock(PublicPropertySearchService::class);
        $properties->shouldReceive('validateCriteria')->once()->with([])->andReturn([]);
        $properties->shouldReceive('search')->once()->with([])->andReturn([]);
        $this->app->instance(PublicPropertySearchService::class, $properties);

        $this->artisan('chatbot:provider-smoke-test', [
            '--live' => true,
            '--check' => 'property',
        ])
            ->expectsOutputToContain('Expected tool result: success')
            ->expectsOutputToContain('Final response present: no')
            ->expectsOutputToContain('tool completed but final response was empty')
            ->assertFailed();
    }

    public function test_provider_connection_exception_reports_nested_illuminate_connection_exception(): void
    {
        Log::shouldReceive('warning')->once()->with('Chatbot provider smoke test failed.', \Mockery::on(
            fn (array $context): bool => $context['exception'] === ProviderConnectionException::class
                && $context['previous_exception_classes'] === [ConnectionException::class]
                && $context['transport_error_code'] === null
                && $context['http_status'] === null,
        ));
        PublicRealEstateAssistant::fake(function (): never {
            throw ProviderConnectionException::forProvider(
                'gemini',
                7,
                new ConnectionException('private connection message and request details')
            );
        });

        $exitCode = Artisan::call('chatbot:provider-smoke-test', [
            '--live' => true,
            '--provider' => 'gemini',
            '--model' => 'test-gemini-model',
            '--check' => 'text',
        ]);
        $output = Artisan::output();
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Provider response received: no', $output);
        $this->assertStringContainsString('Exception: '.ProviderConnectionException::class, $output);
        $this->assertStringContainsString('Previous exception classes: '.ConnectionException::class, $output);
        $this->assertStringContainsString('Transport error code: unavailable', $output);
        $this->assertStringContainsString('Actual HTTP status: unavailable', $output);
        $this->assertStringContainsString('provider connection failed before a completed provider response', $output);
        $this->assertStringNotContainsString('private connection message', $output);
        $this->assertStringNotContainsString('request details', $output);

        PublicRealEstateAssistant::assertPromptedTimes(1);
    }

    public function test_nested_guzzle_connect_exception_reports_only_synthetic_errno(): void
    {
        $requestDetails = 'https://private.example.test/path?key=secret-api-key';
        $connectException = new ConnectException(
            'private transport message '.$requestDetails,
            new Request('POST', $requestDetails),
            null,
            [
                'errno' => 77,
                'url' => $requestDetails,
                'headers' => ['Authorization' => 'Bearer secret-api-key'],
            ],
        );
        $connectionException = new ConnectionException(
            'private Illuminate connection message',
            0,
            $connectException,
        );

        Log::shouldReceive('warning')->once()->with('Chatbot provider smoke test failed.', \Mockery::on(
            fn (array $context): bool => $context['previous_exception_classes'] === [
                ConnectionException::class,
                ConnectException::class,
            ]
                && $context['transport_error_code'] === 77
                && $context['http_status'] === null
                && ! str_contains(json_encode($context), 'secret-api-key')
                && ! str_contains(json_encode($context), 'private.example.test'),
        ));
        PublicRealEstateAssistant::fake(function () use ($connectionException): never {
            throw ProviderConnectionException::forProvider('gemini', 7, $connectionException);
        });

        $exitCode = Artisan::call('chatbot:provider-smoke-test', [
            '--live' => true,
            '--provider' => 'gemini',
            '--model' => 'test-gemini-model',
            '--check' => 'text',
        ]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString(
            'Previous exception classes: '.ConnectionException::class.', '.ConnectException::class,
            $output,
        );
        $this->assertStringContainsString('Transport error code: 77', $output);
        $this->assertStringContainsString('Actual HTTP status: unavailable', $output);
        $this->assertStringNotContainsString('private transport message', $output);
        $this->assertStringNotContainsString('private.example.test', $output);
        $this->assertStringNotContainsString('secret-api-key', $output);
        $this->assertStringNotContainsString('Authorization', $output);
    }

    public function test_overloaded_exception_reports_status_only_when_previous_http_response_exists(): void
    {
        $requestException = new RequestException(new HttpResponse(new Response(503)));
        PublicRealEstateAssistant::fake(function () use ($requestException): never {
            throw ProviderOverloadedException::forProvider('gemini', 503, $requestException);
        });

        $this->artisan('chatbot:provider-smoke-test', [
            '--live' => true,
            '--provider' => 'gemini',
            '--model' => 'test-gemini-model',
            '--check' => 'text',
        ])
            ->expectsOutputToContain('Provider response received: yes')
            ->expectsOutputToContain('Actual HTTP status: 503')
            ->expectsOutputToContain('provider reported a transient overload or unavailable response')
            ->assertFailed();
    }

    public function test_secret_exception_messages_never_appear_in_command_output_or_logs(): void
    {
        Log::shouldReceive('warning')->once()->with('Chatbot provider smoke test failed.', \Mockery::on(
            fn (array $context): bool => ! str_contains(json_encode($context), 'secret key, private CRM row'),
        ));
        PublicRealEstateAssistant::fake(function (): never {
            throw new RuntimeException('secret key, private CRM row');
        });

        $exitCode = Artisan::call('chatbot:provider-smoke-test', [
            '--live' => true,
            '--check' => 'text',
        ]);
        $output = Artisan::output();
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Exception: '.RuntimeException::class, $output);
        $this->assertStringNotContainsString('secret key, private CRM row', $output);
    }
}
