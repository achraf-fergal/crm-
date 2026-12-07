<?php

namespace App\Console\Commands;

use App\Ai\Agents\PublicRealEstateAssistant;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Console\Command;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Events\StartingStep;
use Laravel\Ai\Events\StepCompleted;
use Laravel\Ai\Events\ToolFailed;
use Laravel\Ai\Events\ToolInvoked;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Responses\AgentResponse;
use Laravel\Ai\Tools\ToolNameResolver;
use Throwable;

class ChatbotProviderSmokeTest extends Command
{
    protected $signature = 'chatbot:provider-smoke-test
                            {--provider= : Provider to test (openai or gemini)}
                            {--model= : Compatible text model to test}
                            {--check=both : Check text, property, project, or both}
                            {--live : Explicitly authorize a real provider request}';

    protected $description = 'Teste localement un fournisseur IA et les outils de recherche CRM du chatbot.';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Cette commande de diagnostic est désactivée en production.');

            return self::FAILURE;
        }

        if (! $this->option('live')) {
            $this->error('Aucun appel ne sera effectué sans l’option explicite --live.');

            return self::FAILURE;
        }

        $provider = $this->option('provider') ?: config('chatbot.ai.provider');
        $model = $this->option('model') ?: config('chatbot.ai.model');
        $check = $this->option('check');
        $providerKeys = [
            'openai' => config('ai.providers.openai.key'),
            'gemini' => config('ai.providers.gemini.key'),
        ];

        if (! is_string($provider) || ! array_key_exists($provider, $providerKeys)) {
            $this->error('Fournisseur non pris en charge. Choisissez openai ou gemini.');

            return self::FAILURE;
        }

        if (! is_string($model) || trim($model) === '') {
            $this->error('Un modèle compatible doit être indiqué avec --model ou CHATBOT_AI_MODEL.');

            return self::FAILURE;
        }

        if (! is_string($providerKeys[$provider]) || trim($providerKeys[$provider]) === '') {
            $this->error('La clé API du fournisseur sélectionné est absente de la configuration.');

            return self::FAILURE;
        }

        if (! in_array($check, ['text', 'property', 'project', 'both'], true)) {
            $this->error('Valeur --check invalide. Choisissez text, property, project ou both.');

            return self::FAILURE;
        }

        $checks = $check === 'both' ? ['property', 'project'] : [$check];
        $this->info("Test du fournisseur {$provider} avec le modèle ".trim($model).'.');
        $startedAt = microtime(true);
        $allPassed = true;

        foreach ($checks as $type) {
            $expectedTool = match ($type) {
                'property' => 'SearchAvailableProperties',
                'project' => 'SearchPublishedProjects',
                default => null,
            };
            $query = match ($type) {
                'property' => 'Quels biens immobiliers sont actuellement disponibles ?',
                'project' => 'Quels projets immobiliers sont actuellement publiés ?',
                default => 'Reply with the single word READY. This is a synthetic text generation check.',
            };
            $agent = (new PublicRealEstateAssistant)->withoutSessionHistory();

            if ($type === 'text') {
                // Reuse the existing agent instructions while explicitly replacing its CRM tools with none.
                $agent->withTools([]);
            }

            $trace = [
                'request_started' => false,
                'provider_response_received' => false,
                'exception_class' => null,
                'http_status' => null,
                'previous_exception_classes' => [],
                'transport_error_code' => null,
                'tool_names' => [],
                'tool_results' => [],
                'tool_failure_exception_classes' => [],
                'has_final_response' => false,
            ];
            $checkStartedAt = microtime(true);

            Event::listen(StartingStep::class, function (StartingStep $event) use ($agent, &$trace): void {
                if ($event->agent === $agent) {
                    $trace['request_started'] = true;
                }
            });

            Event::listen(StepCompleted::class, function (StepCompleted $event) use ($agent, &$trace): void {
                if ($event->agent !== $agent) {
                    return;
                }

                $trace['request_started'] = true;

                if ($event->response->raw !== null) {
                    $trace['provider_response_received'] = true;
                    $trace['http_status'] = $event->response->raw->status();
                }

                foreach ($event->response->toolCalls as $toolCall) {
                    $trace['tool_names'][] = $this->safeToolName($toolCall->name);
                }
            });

            Event::listen(ToolInvoked::class, function (ToolInvoked $event) use ($agent, &$trace): void {
                if ($event->agent !== $agent) {
                    return;
                }

                $trace['tool_results'][$this->safeToolName(ToolNameResolver::resolve($event->tool))][] = true;
            });

            Event::listen(ToolFailed::class, function (ToolFailed $event) use ($agent, &$trace): void {
                if ($event->agent !== $agent) {
                    return;
                }

                $toolName = $this->safeToolName(
                    ToolNameResolver::resolve($event->tool)
                );

                $trace['tool_results'][$toolName][] = false;

                // Record only the exception class, never its message.
                $trace['tool_failure_exception_classes'][] = $event->exception::class;
            });

            try {
                /** @var AgentResponse $response */
                $response = $agent->prompt($query, provider: $provider, model: trim($model));
                $trace['request_started'] = true;
                $trace['provider_response_received'] = true;
                $trace['http_status'] = $response->raw?->status() ?? $trace['http_status'];
                $trace['has_final_response'] = is_string($response->text) && trim($response->text) !== '';

                foreach ($response->toolCalls as $toolCall) {
                    $trace['tool_names'][] = $this->safeToolName($toolCall->name);
                }

                foreach ($response->toolResults as $toolResult) {
                    $trace['tool_results'][$this->safeToolName($toolResult->name)][] = $toolResult->successful();
                }
            } catch (Throwable $exception) {
                $trace['exception_class'] = $exception::class;

                $failureDetails = $this->connectionFailureDetails($exception);
                $trace['previous_exception_classes'] = $failureDetails['previous_exception_classes'];
                $trace['transport_error_code'] = $failureDetails['transport_error_code'];

                $httpStatus = $this->httpStatusFromException($exception);

                if ($httpStatus !== null) {
                    $trace['provider_response_received'] = true;
                    $trace['http_status'] = $httpStatus;
                }
            }

            $trace['tool_names'] = array_values(array_unique(array_filter($trace['tool_names'])));
            $trace['tool_failure_exception_classes'] = array_values(
                array_unique(
                    array_filter($trace['tool_failure_exception_classes'])
                )
            );
            $selectedExpectedTool = $expectedTool !== null && in_array($expectedTool, $trace['tool_names'], true);
            $expectedToolResults = $expectedTool === null ? [] : ($trace['tool_results'][$expectedTool] ?? []);
            $toolSucceeded = $expectedTool === null || ! $selectedExpectedTool || $expectedToolResults === []
                ? null
                : (in_array(true, $expectedToolResults, true) && ! in_array(false, $expectedToolResults, true));
            $passed = $type === 'text'
                ? $trace['exception_class'] === null && $trace['has_final_response']
                : $trace['exception_class'] === null && $selectedExpectedTool && $toolSucceeded === true && $trace['has_final_response'];
            $allPassed = $allPassed && $passed;

            $this->line("Check: {$type}");
            $this->line('  Provider request started: '.($trace['request_started'] ? 'yes' : 'no'));
            $this->line('  Provider response received: '.($trace['provider_response_received'] ? 'yes' : 'no'));
            $this->line('  Exception: '.($trace['exception_class'] ?? 'none'));
            $this->line('  Previous exception classes: '.($trace['previous_exception_classes'] === []
                ? 'none'
                : implode(', ', $trace['previous_exception_classes'])));
            $this->line('  Transport error code: '.($trace['transport_error_code'] === null
                ? 'unavailable'
                : $trace['transport_error_code']));
            $this->line('  Actual HTTP status: '.($trace['http_status'] === null ? 'unavailable' : $trace['http_status']));
            $this->line('  Requested tools: '.($trace['tool_names'] === [] ? 'none' : implode(', ', $trace['tool_names'])));
            $this->line('  Expected tool selected: '.($expectedTool === null ? 'not applicable' : ($selectedExpectedTool ? 'yes' : 'no')));
            $this->line('  Expected tool result: '.($expectedTool === null ? 'not applicable' : ($toolSucceeded === null ? 'not run' : ($toolSucceeded ? 'success' : 'failure'))));
            $this->line(
                '  Tool failure exception classes: '.
                ($trace['tool_failure_exception_classes'] === []
                    ? 'none'
                    : implode(', ', $trace['tool_failure_exception_classes']))
            );
            $this->line('  Final response present: '.($trace['has_final_response'] ? 'yes' : 'no'));
            $this->line('  Safe failure reason: '.$this->failureReason($type, $trace, $selectedExpectedTool, $toolSucceeded));
            $this->line('  Duration: '.number_format(microtime(true) - $checkStartedAt, 2).' s');

            if (! $passed) {
                Log::warning('Chatbot provider smoke test failed.', [
                    'provider' => $provider,
                    'model' => trim($model),
                    'check' => $type,
                    'tool_failure_exception_classes' => $trace['tool_failure_exception_classes'],
                    'provider_response_received' => $trace['provider_response_received'],
                    'exception' => $trace['exception_class'],
                    'previous_exception_classes' => $trace['previous_exception_classes'],
                    'transport_error_code' => $trace['transport_error_code'],
                    'http_status' => $trace['http_status'],
                    'requested_tools' => $trace['tool_names'],
                    'expected_tool_selected' => $selectedExpectedTool,
                    'expected_tool_succeeded' => $toolSucceeded,
                    'final_response_present' => $trace['has_final_response'],
                ]);
            }
        }

        $this->line('Fournisseur: '.$provider.' | Durée totale: '.number_format(microtime(true) - $startedAt, 2).' s');

        return $allPassed ? self::SUCCESS : self::FAILURE;
    }

    private function httpStatusFromException(Throwable $exception): ?int
    {
        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof RequestException && $current->response !== null) {
                return $current->response->status();
            }
        }

        return null;
    }

    /**
     * @return array{previous_exception_classes: list<class-string>, transport_error_code: int|null}
     */
    private function connectionFailureDetails(Throwable $exception): array
    {
        $previousClasses = [];
        $transportErrorCode = null;

        for ($current = $exception->getPrevious(); $current !== null; $current = $current->getPrevious()) {
            $previousClasses[] = $current::class;

            if (! $current instanceof ConnectException) {
                continue;
            }

            $errno = $current->getHandlerContext()['errno'] ?? null;

            if (is_int($errno) || (is_string($errno) && ctype_digit($errno))) {
                $transportErrorCode = (int) $errno;
            }
        }

        return [
            'previous_exception_classes' => array_values(array_unique($previousClasses)),
            'transport_error_code' => $transportErrorCode,
        ];
    }

    private function safeToolName(string $name): string
    {
        return preg_replace('/[^A-Za-z0-9_.-]/', '', $name) ?: 'unknown';
    }

    private function failureReason(
        string $type,
        array $trace,
        bool $selectedExpectedTool,
        ?bool $toolSucceeded
    ): string {
        if ($trace['exception_class'] === ProviderConnectionException::class) {
            return 'provider connection failed before a completed provider response';
        }

        if ($trace['exception_class'] === ProviderOverloadedException::class) {
            return 'provider reported a transient overload or unavailable response';
        }

        if (
            $type !== 'text'
            && $selectedExpectedTool
            && $toolSucceeded === false
        ) {
            return 'expected CRM tool execution failed';
        }

        if ($trace['exception_class'] !== null) {
            return 'provider or agent raised an exception';
        }

        if ($type === 'text') {
            return $trace['has_final_response']
                ? 'none'
                : 'provider returned no text';
        }

        if (! $selectedExpectedTool) {
            return 'provider response did not select the expected CRM tool';
        }

        if ($toolSucceeded !== true) {
            return 'expected CRM tool did not complete successfully';
        }

        return $trace['has_final_response']
            ? 'none'
            : 'tool completed but final response was empty';
    }
}
