<?php

namespace App\Http\Controllers\Public;

use App\Ai\Agents\PublicRealEstateAssistant;
use App\Exceptions\Chatbot\AgentStepLimitExceeded;
use App\Http\Controllers\Controller;
use App\Services\Chatbot\ChatbotTurnDiagnostics;
use App\Services\Chatbot\ChatbotLanguageResolver;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Http\Client\RequestException as HttpRequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Responses\Data\FinishReason;
use Throwable;

class ChatbotController extends Controller
{
    public function message(Request $request): JsonResponse
    {
        $input = $request->input('message');
        $message = is_string($input) ? trim($input) : $input;

        $validator = Validator::make(['message' => $message], [
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'message.required' => 'Veuillez saisir un message.',
            'message.string' => 'Le message doit être du texte.',
            'message.max' => 'Le message ne peut pas dépasser 2000 caractères.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first('message'),
            ], 422);
        }

        $message = $validator->validated()['message'];
        $session = $request->session();
        $ttlSeconds = max(1, (int) config('chatbot.session.ttl_minutes', 30)) * 60;
        $lastActivityAt = $session->get('public_chatbot.last_activity_at');
        $isExpired = ! is_numeric($lastActivityAt)
            || now()->timestamp - (int) $lastActivityAt > $ttlSeconds;

        if ($isExpired) {
            $session->forget(['public_chatbot.history', 'public_chatbot.last_activity_at']);
            $history = [];
        } else {
            $history = $this->normalizedHistory($session->get('public_chatbot.history', []));
        }

        $provider = config('chatbot.ai.provider');
        $model = config('chatbot.ai.model');
        $providerKeys = [
            'openai' => config('ai.providers.openai.key'),
            'gemini' => config('ai.providers.gemini.key'),
        ];

        if (! is_string($provider)
            || ! array_key_exists($provider, $providerKeys)
            || ! is_string($model)
            || trim($model) === ''
            || ! is_string($providerKeys[$provider])
            || trim($providerKeys[$provider]) === '') {
            return response()->json([
                'success' => false,
                'message' => 'Le service de discussion est temporairement indisponible. Veuillez réessayer.',
            ], 503);
        }

        $diagnostics = app(ChatbotTurnDiagnostics::class);
        $diagnostics->begin();

        // PHP execution time is a server-side request limit, separate from provider HTTP timeouts.
        if (function_exists('set_time_limit')) {
            $executionLimit = min(300, max(30, (int) config('chatbot.execution.php_max_execution_seconds', 180)));
            set_time_limit($executionLimit);
        }

        $agentResponse = null;
        $failureReason = null;

        try {
            // The agent reads session history. Save the current user turn only after
            // prompt() so it is included once, as the current prompt, not twice.
            $assistant = (new PublicRealEstateAssistant)->withCurrentTurnLanguage(
                app(ChatbotLanguageResolver::class)->resolve($message),
            );

            $agentResponse = $assistant->prompt(
                $message,
                provider: $provider,
                model: trim($model),
            );
            $answer = trim($agentResponse->text);
            if ($this->unexecutedFinalStepToolCount($agentResponse) > 0) {
                throw new AgentStepLimitExceeded(
                    'The assistant reached its configured tool execution limit.'
                );
            }

            if ($answer === '') {
                $failureReason = 'empty_agent_response';
                throw new \RuntimeException('The chatbot provider returned an empty response.');
            }
        } catch (Throwable $exception) {
            $transportDetails = $this->providerTransportDetails($exception);
            $failureReason ??= match (true) {
                $exception instanceof AgentStepLimitExceeded => 'agent_step_limit_exceeded',
                $exception instanceof ProviderOverloadedException => 'provider_overloaded',
                $exception instanceof ProviderConnectionException => 'provider_connection_failed',
                default => 'unexpected_agent_failure',
            };
            $diagnostics->finish([
                'provider' => $provider,
                'model' => trim($model),
                'failure_reason' => $failureReason,
                'exception_class' => $exception::class,
                'exception_chain_http_statuses' => $this->exceptionChainHttpStatuses($exception),
                'previous_exception_classes' => $transportDetails['previous_exception_classes'],
                'transport_error_code' => $transportDetails['transport_error_code'],
                ...$this->safeAgentResponseSummary($agentResponse),
                'final_answer_present' => false,
            ]);

            Log::warning('Public chatbot turn failed.', [
                'provider' => $provider,
                'model' => trim($model),
                'failure_reason' => $failureReason,
                'exception' => $exception::class,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Le service de discussion est temporairement indisponible. Veuillez réessayer.',
            ], 503);
        }

        $diagnostics->finish([
            'provider' => $provider,
            'model' => trim($model),
            'exception_chain_http_statuses' => [],
            'tool_names_selected' => $agentResponse->toolCalls->pluck('name')->unique()->values()->all(),
            'tool_results' => $agentResponse->toolResults->map(fn ($result): array => [
                'name' => $result->name,
                'successful' => $result->successful(),
            ])->values()->all(),
            ...$this->safeAgentResponseSummary($agentResponse),
            'search_public_knowledge_outcomes' => $agentResponse->toolResults
                ->where('name', 'SearchPublicKnowledge')
                ->map(fn ($result): array => $diagnostics->safeSemanticToolOutcome($result->result))
                ->values()
                ->all(),
            'final_answer_present' => true,
        ]);

        $history[] = ['role' => 'user', 'content' => mb_substr($message, 0, 4000)];
        $history[] = ['role' => 'assistant', 'content' => mb_substr($answer, 0, 4000)];

        $session->put('public_chatbot.history', array_slice($history, -12));
        $session->put('public_chatbot.last_activity_at', now()->timestamp);

        return response()->json([
            'success' => true,
            'message' => $answer,
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $request->session()->forget([
            'public_chatbot.history',
            'public_chatbot.last_activity_at',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'La conversation a été réinitialisée.',
        ]);
    }

    /**
     * @return array<int, array{role: string, content: string}>
     */
    private function normalizedHistory(mixed $history): array
    {
        if (! is_array($history)) {
            return [];
        }

        $normalized = [];

        foreach ($history as $item) {
            if (! is_array($item)) {
                continue;
            }

            $role = $item['role'] ?? null;
            $content = $item['content'] ?? null;

            if (! in_array($role, ['user', 'assistant'], true) || ! is_string($content)) {
                continue;
            }

            $content = mb_substr(trim($content), 0, 4000);
            if ($content === '') {
                continue;
            }

            $normalized[] = ['role' => $role, 'content' => $content];
        }

        return array_slice($normalized, -12);
    }

    /** @return array<int, int> */
    private function exceptionChainHttpStatuses(Throwable $exception): array
    {
        $statuses = [];

        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof HttpRequestException && $current->response !== null) {
                $statuses[] = $current->response->status();
            }
        }

        return array_values(array_unique($statuses));
    }

    /**
     * Extract safe transport information without logging exception messages.
     *
     * @return array{
     *     previous_exception_classes: array<int, string>,
     *     transport_error_code: int|null
     * }
     */
    private function providerTransportDetails(Throwable $exception): array
    {
        $classes = [];
        $transportErrorCode = null;

        for (
            $current = $exception->getPrevious();
            $current !== null;
            $current = $current->getPrevious()
        ) {
            $classes[] = $current::class;

            if ($current instanceof ConnectException) {
                $context = $current->getHandlerContext();
                $errno = $context['errno'] ?? null;

                if (is_int($errno) || (is_string($errno) && ctype_digit($errno))) {
                    $transportErrorCode = (int) $errno;
                }
            }
        }

        return [
            'previous_exception_classes' => array_values(array_unique($classes)),
            'transport_error_code' => $transportErrorCode,
        ];
    }

    /** @return array<string, mixed> */
    private function safeAgentResponseSummary(mixed $agentResponse): array
    {
        if ($agentResponse === null) {
            return [
                'agent_response_returned' => false,
                'configured_max_steps' => $this->configuredMaxSteps(),
                'agent_steps_count' => 0,
                'agent_step_http_statuses' => [],
                'agent_step_summaries' => [],
                'last_step_finish_reason' => null,
                'last_step_tool_call_count' => 0,
                'last_step_failed_tool_result_count' => 0,
                'final_step_unexecuted_tool_count' => 0,
                'last_step_tool_names' => [],
                'last_step_tool_results' => [],
            ];
        }

        $lastStep = $agentResponse->steps->last();

        return [
            'agent_response_returned' => true,
            'configured_max_steps' => $this->configuredMaxSteps(),
            'agent_steps_count' => $agentResponse->steps->count(),
            'agent_step_http_statuses' => $agentResponse->steps
                ->map(fn ($step): ?int => $step->raw?->status())
                ->filter(fn ($status): bool => is_int($status))
                ->values()
                ->all(),
            'agent_step_summaries' => $agentResponse->steps
                ->values()
                ->map(fn ($step, int $index): array => [
                    'step_number' => $index + 1,
                    'finish_reason' => $step->finishReason->value,
                    'tool_names' => collect($step->toolCalls)->pluck('name')->unique()->values()->all(),
                    'tool_results' => collect($step->toolResults)
                        ->map(fn ($result): array => [
                            'name' => $result->name,
                            'successful' => $result->successful(),
                        ])
                        ->values()
                        ->all(),
                ])
                ->all(),
            'last_step_finish_reason' => $lastStep?->finishReason->value,
            'last_step_tool_call_count' => count($lastStep?->toolCalls ?? []),
            'last_step_failed_tool_result_count' => collect($lastStep?->toolResults ?? [])
                ->filter(fn ($result): bool => $result->failed)
                ->count(),
            'final_step_unexecuted_tool_count' => $this->unexecutedFinalStepToolCount($agentResponse),
            'last_step_tool_names' => collect($lastStep?->toolCalls ?? [])
                ->pluck('name')
                ->unique()
                ->values()
                ->all(),
            'last_step_tool_results' => collect($lastStep?->toolResults ?? [])
                ->map(fn ($result): array => [
                    'name' => $result->name,
                    'successful' => $result->successful(),
                ])
                ->values()
                ->all(),
        ];
    }

    private function configuredMaxSteps(): int
    {
        return min(5, max(1, (int) config('chatbot.ai.max_steps', 3)));
    }

    private function unexecutedFinalStepToolCount(mixed $agentResponse): int
    {
        $lastStep = $agentResponse?->steps->last();

        if ($lastStep === null || $lastStep->finishReason !== FinishReason::ToolCalls) {
            return 0;
        }

        return collect($lastStep->toolResults)
            ->filter(fn ($result): bool => $result->failed
                && $result->result === 'The agent reached its maximum number of steps without running this tool call.')
            ->count();
    }
}
