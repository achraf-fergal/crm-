<?php

namespace App\Services\Chatbot;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ChatbotTurnDiagnostics
{
    private ?string $turnId = null;

    /** @var array<int, array{stage: string, details: array<string, mixed>}> */
    private array $events = [];

    public function begin(): void
    {
        $this->turnId = (string) Str::uuid();
        $this->events = [];
    }

    /** @param array<string, mixed> $safeDetails */
    public function record(string $stage, array $safeDetails): void
    {
        if (! $this->enabled()) {
            return;
        }

        $this->events[] = [
            'stage' => $stage,
            'details' => $safeDetails,
        ];
    }

    /** @param array<string, mixed> $safeSummary */
    public function finish(array $safeSummary): void
    {
        try {
            if ($this->enabled()) {
                Log::info('Public chatbot turn diagnostics.', [
                    'turn_id' => $this->turnId,
                    'summary' => $safeSummary,
                    'stages' => $this->events,
                ]);
            }
        } catch (Throwable) {
            // Diagnostics must never interrupt a public chatbot response.
        } finally {
            $this->events = [];
            $this->turnId = null;
        }
    }

    /** @return array{status: string, result_count: int|null} */
    public function safeSemanticToolOutcome(mixed $result): array
    {
        if (! is_string($result)) {
            return ['status' => 'unavailable', 'result_count' => null];
        }

        $data = json_decode($result, true);
        $status = is_array($data) && is_string($data['status'] ?? null)
            ? $data['status']
            : 'unavailable';
        $allowedStatuses = [
            'ok',
            'no_current_public_evidence',
            'semantic_search_unavailable',
            'invalid_request',
            'encoding_failed',
        ];

        return [
            'status' => in_array($status, $allowedStatuses, true) ? $status : 'unavailable',
            'result_count' => is_array($data) && is_int($data['result_count'] ?? null)
                ? max(0, $data['result_count'])
                : null,
        ];
    }

    private function enabled(): bool
    {
        return app()->environment(['local', 'testing'])
            && (bool) config('chatbot.diagnostics.enabled', false);
    }
}
