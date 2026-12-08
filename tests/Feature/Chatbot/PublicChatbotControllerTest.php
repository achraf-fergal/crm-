<?php

namespace Tests\Feature\Chatbot;

use App\Ai\Agents\PublicRealEstateAssistant;
use App\Exceptions\Chatbot\AgentStepLimitExceeded;
use App\Http\Controllers\Public\ChatbotController;
use App\Services\Chatbot\ChatbotTurnDiagnostics;
use App\Services\Chatbot\PublicProjectSearchService;
use App\Services\Chatbot\PublicPropertySearchService;
use App\Services\Chatbot\Rag\RagCandidateRevalidationService;
use App\Services\Chatbot\Rag\RagSemanticVectorSearchService;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response as HttpResponse;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Responses\AgentResponse;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\Step;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Responses\Data\ToolResult;
use RuntimeException;
use Tests\TestCase;

class PublicChatbotControllerTest extends TestCase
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

    public function test_openai_provider_and_configured_model_are_used_without_a_real_api_call(): void
    {
        $selected = null;
        PublicRealEstateAssistant::fake(function ($prompt, $attachments, $provider, $model) use (&$selected): string {
            $selected = [$provider->name(), $model];

            return 'Réponse simulée.';
        });

        $this->postJson(route('public.chatbot.message'), ['message' => 'Bonjour'])
            ->assertOk();

        $this->assertSame(['openai', 'test-openai-model'], $selected);
        PublicRealEstateAssistant::assertPromptedTimes(1);
    }

    public function test_gemini_provider_and_configured_model_are_used_without_a_real_api_call(): void
    {
        config([
            'chatbot.ai.provider' => 'gemini',
            'chatbot.ai.model' => 'test-gemini-model',
        ]);
        $selected = null;
        PublicRealEstateAssistant::fake(function ($prompt, $attachments, $provider, $model) use (&$selected): string {
            $selected = [$provider->name(), $model];

            return 'Réponse simulée.';
        });

        $this->postJson(route('public.chatbot.message'), ['message' => 'Bonjour'])
            ->assertOk();

        $this->assertSame(['gemini', 'test-gemini-model'], $selected);
        PublicRealEstateAssistant::assertPromptedTimes(1);
    }

    public function test_agent_timeout_and_step_budget_are_configurable_and_bounded(): void
    {
        config([
            'chatbot.ai.request_timeout_seconds' => 42,
            'chatbot.ai.max_steps' => 4,
        ]);

        $agent = new PublicRealEstateAssistant;

        $this->assertSame(42, $agent->timeout());
        $this->assertSame(4, $agent->maxSteps());

        config([
            'chatbot.ai.request_timeout_seconds' => 999,
            'chatbot.ai.max_steps' => 999,
        ]);

        $this->assertSame(60, $agent->timeout());
        $this->assertSame(5, $agent->maxSteps());
    }

    public function test_agent_instructions_discourage_repeating_successful_searches(): void
    {
        $instructions = (string) (new PublicRealEstateAssistant)->instructions();

        $this->assertStringContainsString('Do not invoke the same search tool repeatedly with unchanged criteria.', $instructions);
        $this->assertStringContainsString('Reuse successful tool results already obtained during the current turn.', $instructions);
        $this->assertStringContainsString('Never sacrifice data accuracy or current SQLite validation to reduce tool calls.', $instructions);
    }

    public function test_optional_turn_diagnostics_exclude_prompt_and_response_content(): void
    {
        config(['chatbot.diagnostics.enabled' => true]);
        $privatePrompt = 'private visitor question that must not be logged';
        $privateAnswer = 'private CRM evidence that must not be logged';

        Log::shouldReceive('info')
            ->once()
            ->with('Public chatbot turn diagnostics.', \Mockery::on(function (array $context) use ($privatePrompt, $privateAnswer): bool {
                $serialized = json_encode($context, JSON_UNESCAPED_UNICODE);

                $this->assertStringNotContainsString($privatePrompt, $serialized);
                $this->assertStringNotContainsString($privateAnswer, $serialized);
                $this->assertSame(true, $context['summary']['final_answer_present']);
                $this->assertSame([], $context['summary']['tool_names_selected']);

                return true;
            }));

        PublicRealEstateAssistant::fake([$privateAnswer]);

        $this->postJson(route('public.chatbot.message'), ['message' => $privatePrompt])
            ->assertOk();
    }

    public function test_diagnostics_logging_failure_does_not_fail_or_prevent_saving_a_successful_turn(): void
    {
        config(['chatbot.diagnostics.enabled' => true]);
        Log::shouldReceive('info')
            ->once()
            ->andThrow(new RuntimeException('private log transport details'));
        PublicRealEstateAssistant::fake(['Valid answer.']);

        $this->postJson(route('public.chatbot.message'), ['message' => 'Question with valid answer.'])
            ->assertOk()
            ->assertJsonPath('message', 'Valid answer.');

        $this->assertSame('Valid answer.', session('public_chatbot.history.1.content'));
    }

    public function test_enabled_flag_cannot_turn_on_chatbot_diagnostics_in_production(): void
    {
        config(['chatbot.diagnostics.enabled' => true]);
        $this->app['env'] = 'production';
        Log::shouldReceive('info')->never();

        $diagnostics = app(ChatbotTurnDiagnostics::class);
        $diagnostics->begin();
        $diagnostics->record('test_stage', ['successful' => true]);
        $diagnostics->finish(['final_answer_present' => true]);
    }

    public function test_widget_transport_diagnostics_report_only_exception_classes_and_errno(): void
    {
        config([
            'chatbot.diagnostics.enabled' => true,
            'chatbot.ai.provider' => 'gemini',
            'chatbot.ai.model' => 'test-gemini-model',
        ]);
        $connectException = new ConnectException(
            'private request URL and secret token',
            new Request('POST', 'https://example.invalid/private-token'),
            null,
            ['errno' => 7, 'url' => 'https://example.invalid/private-token'],
        );
        $providerException = ProviderConnectionException::forProvider('gemini', 0, $connectException);

        Log::shouldReceive('info')
            ->once()
            ->with('Public chatbot turn diagnostics.', \Mockery::on(function (array $context): bool {
                $summary = $context['summary'];
                $serialized = json_encode($context, JSON_UNESCAPED_UNICODE);

                $this->assertSame([ConnectException::class], $summary['previous_exception_classes']);
                $this->assertSame(7, $summary['transport_error_code']);
                $this->assertFalse($summary['agent_response_returned']);
                $this->assertSame([], $summary['agent_step_http_statuses']);
                $this->assertSame([], $summary['exception_chain_http_statuses']);
                $this->assertStringNotContainsString('private request URL and secret token', $serialized);
                $this->assertStringNotContainsString('private-token', $serialized);

                return true;
            }));
        Log::shouldReceive('warning')
            ->once()
            ->with('Public chatbot turn failed.', [
                'provider' => 'gemini',
                'model' => 'test-gemini-model',
                'failure_reason' => 'provider_connection_failed',
                'exception' => ProviderConnectionException::class,
            ]);
        PublicRealEstateAssistant::fake(function () use ($providerException): never {
            throw $providerException;
        });

        $this->postJson(route('public.chatbot.message'), ['message' => 'Transient connection error.'])
            ->assertStatus(503)
            ->assertJsonPath('success', false);
    }

    public function test_widget_keeps_provider_http_503_distinct_from_transport_and_step_limit_failures(): void
    {
        config([
            'chatbot.diagnostics.enabled' => true,
            'chatbot.ai.provider' => 'gemini',
            'chatbot.ai.model' => 'test-gemini-model',
        ]);
        $requestException = new RequestException(new HttpResponse(new Response(503)));
        $providerException = ProviderOverloadedException::forProvider('gemini', 503, $requestException);

        Log::shouldReceive('info')
            ->once()
            ->with('Public chatbot turn diagnostics.', \Mockery::on(function (array $context): bool {
                $summary = $context['summary'];

                $this->assertSame('provider_overloaded', $summary['failure_reason']);
                $this->assertFalse($summary['agent_response_returned']);
                $this->assertSame([], $summary['agent_step_http_statuses']);
                $this->assertSame([503], $summary['exception_chain_http_statuses']);
                $this->assertSame([RequestException::class], $summary['previous_exception_classes']);
                $this->assertNull($summary['transport_error_code']);
                $this->assertSame(0, $summary['final_step_unexecuted_tool_count']);

                return true;
            }));
        Log::shouldReceive('warning')
            ->once()
            ->with('Public chatbot turn failed.', [
                'provider' => 'gemini',
                'model' => 'test-gemini-model',
                'failure_reason' => 'provider_overloaded',
                'exception' => ProviderOverloadedException::class,
            ]);
        PublicRealEstateAssistant::fake(function () use ($providerException): never {
            throw $providerException;
        });

        $this->postJson(route('public.chatbot.message'), ['message' => 'Temporary provider failure.'])
            ->assertStatus(503)
            ->assertJsonPath('success', false);
    }

    public function test_conversation_context_diagnostics_record_counts_and_age_without_content(): void
    {
        config(['chatbot.diagnostics.enabled' => true]);
        $history = [
            ['role' => 'user', 'content' => 'private old question'],
            ['role' => 'assistant', 'content' => 'private old answer'],
        ];
        $lastActivityAt = now()->subMinutes(2)->timestamp;

        Log::shouldReceive('info')
            ->once()
            ->with('Public chatbot turn diagnostics.', \Mockery::on(function (array $context) use ($history): bool {
                $stage = collect($context['stages'])->firstWhere('stage', 'conversation_context')['details'];
                $serialized = json_encode($context, JSON_UNESCAPED_UNICODE);

                $this->assertSame(2, $stage['history_message_count']);
                $this->assertSame(mb_strlen($history[0]['content'].$history[1]['content']), $stage['history_characters_total']);
                $this->assertGreaterThanOrEqual(120, $stage['history_age_seconds']);
                $this->assertLessThan(130, $stage['history_age_seconds']);
                $this->assertStringNotContainsString('private old question', $serialized);
                $this->assertStringNotContainsString('private old answer', $serialized);

                return true;
            }));
        PublicRealEstateAssistant::fake(function (): string {
            collect((new PublicRealEstateAssistant)->messages())->all();

            return 'Safe answer.';
        });

        $this->withSession(['public_chatbot' => [
            'history' => $history,
            'last_activity_at' => $lastActivityAt,
        ]])->postJson(route('public.chatbot.message'), ['message' => 'Current question'])
            ->assertOk();
    }

    public function test_two_tool_rounds_followed_by_a_final_answer_are_accepted(): void
    {
        config(['chatbot.ai.max_steps' => 3]);

        $semanticSearch = \Mockery::mock(RagSemanticVectorSearchService::class);
        $semanticSearch->shouldReceive('search')
            ->twice()
            ->with('description', 1)
            ->andReturn([]);
        app()->instance(RagSemanticVectorSearchService::class, $semanticSearch);

        $revalidation = \Mockery::mock(RagCandidateRevalidationService::class);
        $revalidation->shouldReceive('filterEligibleWithEvidence')
            ->twice()
            ->with([])
            ->andReturn([]);
        app()->instance(RagCandidateRevalidationService::class, $revalidation);

        PublicRealEstateAssistant::fake([
            new ToolCall('call-1', 'SearchPublicKnowledge', ['query' => 'description', 'limit' => 1]),
            new ToolCall('call-2', 'SearchPublicKnowledge', ['query' => 'description', 'limit' => 1]),
            'Final answer after both tool rounds.',
        ]);

        $this->postJson(route('public.chatbot.message'), ['message' => 'Describe a quiet project.'])
            ->assertOk()
            ->assertJsonPath('message', 'Final answer after both tool rounds.');

        $this->assertSame('Final answer after both tool rounds.', session('public_chatbot.history.1.content'));
    }

    public function test_three_tool_rounds_followed_by_a_final_answer_fit_a_four_step_budget(): void
    {
        config(['chatbot.diagnostics.enabled' => true]);
        config(['chatbot.ai.max_steps' => 4]);

        $semanticSearch = \Mockery::mock(RagSemanticVectorSearchService::class);
        $semanticSearch->shouldReceive('search')->once()->with('green project', 1)->andReturn([]);
        app()->instance(RagSemanticVectorSearchService::class, $semanticSearch);

        $revalidation = \Mockery::mock(RagCandidateRevalidationService::class);
        $revalidation->shouldReceive('filterEligibleWithEvidence')->once()->with([])->andReturn([]);
        app()->instance(RagCandidateRevalidationService::class, $revalidation);

        $projects = \Mockery::mock(PublicProjectSearchService::class);
        $projects->shouldReceive('validateCriteria')->once()->with(['search' => 'project'])->andReturn(['search' => 'project']);
        $projects->shouldReceive('search')->once()->with(['search' => 'project'])->andReturn([]);
        app()->instance(PublicProjectSearchService::class, $projects);

        $properties = \Mockery::mock(PublicPropertySearchService::class);
        $properties->shouldReceive('validateCriteria')->once()->with(['project_reference' => 'PRJ-1'])->andReturn(['project_reference' => 'PRJ-1']);
        $properties->shouldReceive('search')->once()->with(['project_reference' => 'PRJ-1'])->andReturn([]);
        app()->instance(PublicPropertySearchService::class, $properties);

        PublicRealEstateAssistant::fake([
            new ToolCall('semantic', 'SearchPublicKnowledge', ['query' => 'green project', 'limit' => 1]),
            new ToolCall('project', 'SearchPublishedProjects', ['search' => 'project']),
            new ToolCall('property', 'SearchAvailableProperties', ['project_reference' => 'PRJ-1']),
            'Final answer after three required tool rounds.',
        ]);

        Log::shouldReceive('info')
            ->once()
            ->with('Public chatbot turn diagnostics.', \Mockery::on(function (array $context): bool {
                $steps = $context['summary']['agent_step_summaries'];

                $this->assertCount(4, $steps);
                $this->assertSame([
                    ['SearchPublicKnowledge'],
                    ['SearchPublishedProjects'],
                    ['SearchAvailableProperties'],
                    [],
                ], array_column($steps, 'tool_names'));
                $this->assertSame('stop', $steps[3]['finish_reason']);

                return true;
            }));

        $this->postJson(route('public.chatbot.message'), ['message' => 'Find green project listings.'])
            ->assertOk()
            ->assertJsonPath('message', 'Final answer after three required tool rounds.');
    }

    public function test_additional_tool_after_two_rounds_fails_with_a_typed_reason_without_saving_a_turn(): void
    {
        config(['chatbot.diagnostics.enabled' => true]);
        config(['chatbot.ai.max_steps' => 3]);

        $semanticSearch = \Mockery::mock(RagSemanticVectorSearchService::class);
        $semanticSearch->shouldReceive('search')
            ->twice()
            ->with('description', 1)
            ->andReturn([]);
        app()->instance(RagSemanticVectorSearchService::class, $semanticSearch);

        $revalidation = \Mockery::mock(RagCandidateRevalidationService::class);
        $revalidation->shouldReceive('filterEligibleWithEvidence')
            ->twice()
            ->with([])
            ->andReturn([]);
        app()->instance(RagCandidateRevalidationService::class, $revalidation);

        PublicRealEstateAssistant::fake([
            new ToolCall('call-1', 'SearchPublicKnowledge', ['query' => 'description', 'limit' => 1]),
            new ToolCall('call-2', 'SearchPublicKnowledge', ['query' => 'description', 'limit' => 1]),
            new ToolCall('call-at-limit', 'SearchPublicKnowledge', ['query' => 'description', 'limit' => 1]),
        ]);

        Log::shouldReceive('info')
            ->once()
            ->with('Public chatbot turn diagnostics.', \Mockery::on(function (array $context): bool {
                $summary = $context['summary'];

                $this->assertSame('agent_step_limit_exceeded', $summary['failure_reason']);
                $this->assertSame(AgentStepLimitExceeded::class, $summary['exception_class']);
                $this->assertTrue($summary['agent_response_returned']);
                $this->assertSame(3, $summary['configured_max_steps']);
                $this->assertSame(3, $summary['agent_steps_count']);
                $this->assertSame([], $summary['agent_step_http_statuses']);
                $this->assertSame([], $summary['exception_chain_http_statuses']);
                $this->assertSame('tool_calls', $summary['last_step_finish_reason']);
                $this->assertSame(1, $summary['last_step_tool_call_count']);
                $this->assertSame(1, $summary['last_step_failed_tool_result_count']);
                $this->assertSame(1, $summary['final_step_unexecuted_tool_count']);
                $this->assertSame(['SearchPublicKnowledge'], $summary['last_step_tool_names']);
                $this->assertSame([
                    ['name' => 'SearchPublicKnowledge', 'successful' => false],
                ], $summary['last_step_tool_results']);

                return true;
            }));
        Log::shouldReceive('warning')
            ->once()
            ->with('Public chatbot turn failed.', [
                'provider' => 'openai',
                'model' => 'test-openai-model',
                'failure_reason' => 'agent_step_limit_exceeded',
                'exception' => AgentStepLimitExceeded::class,
            ]);

        $priorHistory = [['role' => 'user', 'content' => 'Existing completed turn.']];
        $this->withSession(['public_chatbot' => [
            'history' => $priorHistory,
            'last_activity_at' => now()->timestamp,
        ]])->postJson(route('public.chatbot.message'), ['message' => 'Find a quiet project.'])
            ->assertStatus(503)
            ->assertJsonPath('success', false);

        $this->assertSame($priorHistory, session('public_chatbot.history'));
    }

    public function test_nonempty_text_does_not_hide_an_sdk_final_step_tool_exhaustion_marker(): void
    {
        $response = new AgentResponse('test-invocation', 'Partial answer text.', new TextUsage, new Meta);
        $step = new Step(
            text: 'Partial answer text.',
            toolCalls: [new ToolCall('tool-call-1', 'SearchAvailableProperties', [])],
            toolResults: [new ToolResult(
                id: 'tool-call-1',
                name: 'SearchAvailableProperties',
                arguments: [],
                result: 'The agent reached its maximum number of steps without running this tool call.',
                failed: true,
            )],
            finishReason: FinishReason::ToolCalls,
            usage: new TextUsage,
            meta: new Meta,
            reasoning: '',
            replayBlocks: [],
        );
        $step->withRawResponse(new HttpResponse(new Response(200)));
        $response->withSteps(collect([$step]));

        $this->assertNotSame('', $response->text);
        $detector = new \ReflectionMethod(ChatbotController::class, 'unexecutedFinalStepToolCount');
        $this->assertSame(1, $detector->invoke(new ChatbotController, $response));

        $summarizer = new \ReflectionMethod(ChatbotController::class, 'safeAgentResponseSummary');
        $summary = $summarizer->invoke(new ChatbotController, $response);
        $this->assertTrue($summary['agent_response_returned']);
        $this->assertSame([200], $summary['agent_step_http_statuses']);
        $this->assertSame(1, $summary['last_step_tool_call_count']);
        $this->assertSame(1, $summary['last_step_failed_tool_result_count']);
    }

    public function test_single_semantic_tool_round_followed_by_final_answer_is_accepted(): void
    {
        config(['chatbot.ai.max_steps' => 2]);

        $semanticSearch = \Mockery::mock(RagSemanticVectorSearchService::class);
        $semanticSearch->shouldReceive('search')
            ->once()
            ->with('description', 1)
            ->andReturn([]);
        app()->instance(RagSemanticVectorSearchService::class, $semanticSearch);

        $revalidation = \Mockery::mock(RagCandidateRevalidationService::class);
        $revalidation->shouldReceive('filterEligibleWithEvidence')
            ->once()
            ->with([])
            ->andReturn([]);
        app()->instance(RagCandidateRevalidationService::class, $revalidation);

        PublicRealEstateAssistant::fake([
            new ToolCall('call-1', 'SearchPublicKnowledge', ['query' => 'description', 'limit' => 1]),
            'Final answer after one tool round.',
        ]);

        $this->postJson(route('public.chatbot.message'), ['message' => 'Describe a quiet project.'])
            ->assertOk()
            ->assertJsonPath('message', 'Final answer after one tool round.');
    }

    public function test_missing_selected_provider_key_returns_a_safe_error_without_prompting(): void
    {
        config(['ai.providers.openai.key' => '']);
        PublicRealEstateAssistant::fake(['Réponse simulée.']);

        $this->postJson(route('public.chatbot.message'), ['message' => 'Bonjour'])
            ->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonMissing(['message' => 'test-openai-key']);

        PublicRealEstateAssistant::assertPromptedTimes(0);
    }

    public function test_unsupported_provider_returns_a_safe_error_without_prompting(): void
    {
        config(['chatbot.ai.provider' => 'unsupported']);
        PublicRealEstateAssistant::fake(['Réponse simulée.']);

        $this->postJson(route('public.chatbot.message'), ['message' => 'Bonjour'])
            ->assertStatus(503)
            ->assertJsonPath('success', false);

        PublicRealEstateAssistant::assertPromptedTimes(0);
    }

    public function test_missing_model_returns_a_safe_error_without_prompting(): void
    {
        config(['chatbot.ai.model' => '']);
        PublicRealEstateAssistant::fake(['Réponse simulée.']);

        $this->postJson(route('public.chatbot.message'), ['message' => 'Bonjour'])
            ->assertStatus(503)
            ->assertJsonPath('success', false);

        PublicRealEstateAssistant::assertPromptedTimes(0);
    }

    public function test_guest_can_send_a_message_and_receive_the_agent_json_response(): void
    {
        PublicRealEstateAssistant::fake(['Bonjour, comment puis-je vous aider ?']);

        $response = $this->postJson(route('public.chatbot.message'), [
            'message' => '  Bonjour  ',
        ]);

        $response->assertOk()->assertExactJson([
            'success' => true,
            'message' => 'Bonjour, comment puis-je vous aider ?',
        ]);
        PublicRealEstateAssistant::assertPromptedTimes(1);
        PublicRealEstateAssistant::assertPrompted('Bonjour');
    }

    public function test_successful_turns_are_saved_to_session_with_both_roles(): void
    {
        PublicRealEstateAssistant::fake(['Réponse vérifiée.']);

        $this->postJson(route('public.chatbot.message'), ['message' => 'Cherche un projet.'])
            ->assertOk();

        $this->assertSame([
            ['role' => 'user', 'content' => 'Cherche un projet.'],
            ['role' => 'assistant', 'content' => 'Réponse vérifiée.'],
        ], session('public_chatbot.history'));
    }

    public function test_current_user_message_is_not_loaded_as_old_context_before_prompt(): void
    {
        $observedContext = null;
        PublicRealEstateAssistant::fake(function (string $prompt) use (&$observedContext): string {
            $observedContext = collect((new PublicRealEstateAssistant)->messages())
                ->map(fn ($message): array => [
                    'role' => $message->role->value,
                    'content' => $message->content,
                ])
                ->all();

            return 'Réponse.';
        });

        $this->withSession(['public_chatbot' => [
            'history' => [['role' => 'assistant', 'content' => 'Ancienne réponse.']],
            'last_activity_at' => now()->timestamp,
        ]])->postJson(route('public.chatbot.message'), ['message' => 'Message actuel unique.'])
            ->assertOk();

        $this->assertSame([['role' => 'assistant', 'content' => 'Ancienne réponse.']], $observedContext);
        PublicRealEstateAssistant::assertPrompted('Message actuel unique.');
    }

    public function test_language_switch_keeps_prior_session_context_and_routes_the_latest_arabic_turn(): void
    {
        $observedContext = null;
        PublicRealEstateAssistant::fake(function () use (&$observedContext): string {
            $observedContext = collect((new PublicRealEstateAssistant)->messages())
                ->map(fn ($message): array => [$message->role->value, $message->content])
                ->all();

            return 'سأبحث عن المشاريع المناسبة.';
        });

        $this->withSession(['public_chatbot' => [
            'history' => [
                ['role' => 'user', 'content' => 'Je cherche un appartement près du centre.'],
                ['role' => 'assistant', 'content' => 'Je peux vous aider à chercher.'],
            ],
            'last_activity_at' => now()->timestamp,
        ]])->postJson(route('public.chatbot.message'), ['message' => 'أبحث عن مشروع هادئ قريب من المدينة.'])
            ->assertOk()
            ->assertJsonPath('message', 'سأبحث عن المشاريع المناسبة.');

        $this->assertSame([
            ['user', 'Je cherche un appartement près du centre.'],
            ['assistant', 'Je peux vous aider à chercher.'],
        ], $observedContext);
        $this->assertSame('أبحث عن مشروع هادئ قريب من المدينة.', session('public_chatbot.history.2.content'));
        $this->assertSame('سأبحث عن المشاريع المناسبة.', session('public_chatbot.history.3.content'));
        PublicRealEstateAssistant::assertPrompted('أبحث عن مشروع هادئ قريب من المدينة.');
    }

    public function test_history_is_trimmed_to_twelve_messages_after_each_successful_turn(): void
    {
        $history = [];
        for ($index = 0; $index < 14; $index++) {
            $history[] = ['role' => $index % 2 === 0 ? 'user' : 'assistant', 'content' => 'Ancien '.$index];
        }

        PublicRealEstateAssistant::fake(['Nouvelle réponse.']);

        $this->withSession(['public_chatbot' => [
            'history' => $history,
            'last_activity_at' => now()->timestamp,
        ]])
            ->postJson(route('public.chatbot.message'), ['message' => 'Nouvelle question.'])
            ->assertOk();

        $saved = session('public_chatbot.history');
        $this->assertCount(12, $saved);
        $this->assertSame('Ancien 13', $saved[9]['content']);
        $this->assertSame(['user', 'Nouvelle question.'], [$saved[10]['role'], $saved[10]['content']]);
        $this->assertSame(['assistant', 'Nouvelle réponse.'], [$saved[11]['role'], $saved[11]['content']]);
    }

    public function test_empty_and_overlong_messages_are_rejected_without_prompting_agent(): void
    {
        PublicRealEstateAssistant::fake([]);

        $this->postJson(route('public.chatbot.message'), ['message' => '   '])
            ->assertUnprocessable()
            ->assertJsonPath('success', false);
        $this->postJson(route('public.chatbot.message'), ['message' => str_repeat('a', 2001)])
            ->assertUnprocessable()
            ->assertJsonPath('success', false);

        PublicRealEstateAssistant::assertPromptedTimes(0);
    }

    public function test_empty_agent_response_has_a_distinct_failure_classification(): void
    {
        config([
            'chatbot.diagnostics.enabled' => true,
            'chatbot.ai.provider' => 'gemini',
            'chatbot.ai.model' => 'test-gemini-model',
        ]);

        Log::shouldReceive('info')
            ->once()
            ->with('Public chatbot turn diagnostics.', \Mockery::on(function (array $context): bool {
                $summary = $context['summary'];

                $this->assertSame('empty_agent_response', $summary['failure_reason']);
                $this->assertTrue($summary['agent_response_returned']);
                $this->assertSame(1, $summary['agent_steps_count']);
                $this->assertSame('stop', $summary['last_step_finish_reason']);
                $this->assertSame(0, $summary['last_step_tool_call_count']);
                $this->assertSame(0, $summary['last_step_failed_tool_result_count']);
                $this->assertSame([], $summary['exception_chain_http_statuses']);

                return true;
            }));
        Log::shouldReceive('warning')
            ->once()
            ->with('Public chatbot turn failed.', [
                'provider' => 'gemini',
                'model' => 'test-gemini-model',
                'failure_reason' => 'empty_agent_response',
                'exception' => RuntimeException::class,
            ]);

        PublicRealEstateAssistant::fake(['']);

        $this->postJson(route('public.chatbot.message'), ['message' => 'Answer without text.'])
            ->assertStatus(503)
            ->assertJsonPath('success', false);
    }

    public function test_provider_failure_returns_generic_error_and_does_not_save_a_turn(): void
    {
        Log::shouldReceive('warning')
            ->once()
            ->with('Public chatbot turn failed.', [
                'provider' => 'openai',
                'model' => 'test-openai-model',
                'failure_reason' => 'unexpected_agent_failure',
                'exception' => RuntimeException::class,
            ]);
        PublicRealEstateAssistant::fake(function () {
            throw new RuntimeException('private provider token and stack trace');
        });

        $response = $this->withSession(['public_chatbot' => [
            'history' => [['role' => 'user', 'content' => 'Avant erreur']],
            'last_activity_at' => now()->timestamp,
            'other' => 'keep',
        ]])->postJson(route('public.chatbot.message'), ['message' => 'Question en erreur.']);

        $response->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonMissing(['message' => 'private provider token and stack trace']);
        $this->assertSame([['role' => 'user', 'content' => 'Avant erreur']], session('public_chatbot.history'));
        $this->assertSame(now()->timestamp, session('public_chatbot.last_activity_at'));
        $this->assertSame('keep', session('public_chatbot.other'));
    }

    public function test_unexpired_history_is_sent_as_context_and_activity_timestamp_is_refreshed(): void
    {
        $observedContext = null;
        PublicRealEstateAssistant::fake(function () use (&$observedContext): string {
            $observedContext = collect((new PublicRealEstateAssistant)->messages())
                ->map(fn ($message): array => [$message->role->value, $message->content])
                ->all();

            return 'Réponse récente.';
        });

        $this->withSession(['public_chatbot' => [
            'history' => [['role' => 'user', 'content' => 'Contexte valide.']],
            'last_activity_at' => now()->subMinutes(29)->timestamp,
        ]])->postJson(route('public.chatbot.message'), ['message' => 'Question suivante.'])
            ->assertOk();

        $this->assertSame([['user', 'Contexte valide.']], $observedContext);
        $this->assertGreaterThanOrEqual(now()->subSecond()->timestamp, session('public_chatbot.last_activity_at'));
    }

    public function test_expired_history_is_cleared_before_prompt_and_not_sent_to_the_agent(): void
    {
        $observedContext = null;
        PublicRealEstateAssistant::fake(function () use (&$observedContext): string {
            $observedContext = collect((new PublicRealEstateAssistant)->messages())
                ->map(fn ($message): array => [$message->role->value, $message->content])
                ->all();

            return 'Nouveau départ.';
        });

        $this->withSession(['public_chatbot' => [
            'history' => [['role' => 'assistant', 'content' => 'Contexte périmé.']],
            'last_activity_at' => now()->subMinutes(31)->timestamp,
        ]])->postJson(route('public.chatbot.message'), ['message' => 'Nouvelle question.'])
            ->assertOk();

        $this->assertSame([], $observedContext);
        $this->assertSame([
            ['role' => 'user', 'content' => 'Nouvelle question.'],
            ['role' => 'assistant', 'content' => 'Nouveau départ.'],
        ], session('public_chatbot.history'));
    }

    public function test_reset_removes_only_the_chatbot_history(): void
    {
        $this->withSession([
            'public_chatbot' => [
                'history' => [['role' => 'user', 'content' => 'À effacer']],
                'last_activity_at' => now()->timestamp,
                'preference' => 'keep',
            ],
            'unrelated' => 'keep',
        ])->postJson(route('public.chatbot.reset'))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNull(session('public_chatbot.history'));
        $this->assertNull(session('public_chatbot.last_activity_at'));
        $this->assertSame('keep', session('public_chatbot.preference'));
        $this->assertSame('keep', session('unrelated'));
    }

    public function test_message_route_is_rate_limited_for_anonymous_visitors(): void
    {
        PublicRealEstateAssistant::fake(array_fill(0, 10, 'Réponse simulée.'));

        for ($index = 0; $index < 10; $index++) {
            $this->postJson(route('public.chatbot.message'), ['message' => 'Question '.$index])
                ->assertOk();
        }

        $this->postJson(route('public.chatbot.message'), ['message' => 'Trop de requêtes.'])
            ->assertTooManyRequests();

        PublicRealEstateAssistant::assertPromptedTimes(10);
    }
}
