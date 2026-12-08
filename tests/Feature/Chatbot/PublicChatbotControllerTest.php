<?php

namespace Tests\Feature\Chatbot;

use App\Ai\Agents\PublicRealEstateAssistant;
use Illuminate\Support\Facades\Log;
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

    public function test_provider_failure_returns_generic_error_and_does_not_save_a_turn(): void
    {
        Log::shouldReceive('warning')
            ->once()
            ->with('Chatbot provider request failed.', [
                'provider' => 'openai',
                'model' => 'test-openai-model',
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
