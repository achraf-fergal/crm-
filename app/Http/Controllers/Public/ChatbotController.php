<?php

namespace App\Http\Controllers\Public;

use App\Ai\Agents\PublicRealEstateAssistant;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class ChatbotController extends Controller
{
    private const CHATBOT_EXECUTION_LIMIT_SECONDS = 180;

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

        // A public turn can make two Gemini generation requests and one embedding request.
        // Allow that bounded chain to finish instead of hitting PHP's usual 30-second limit.
        if (function_exists('set_time_limit')) {
            set_time_limit(self::CHATBOT_EXECUTION_LIMIT_SECONDS);
        }

        try {
            // The agent reads session history. Save the current user turn only after
            // prompt() so it is included once, as the current prompt, not twice.
            $answer = trim((string) (new PublicRealEstateAssistant)->prompt(
                $message,
                provider: $provider,
                model: trim($model),
            )->text);

            if ($answer === '') {
                throw new \RuntimeException('The chatbot provider returned an empty response.');
            }
        } catch (Throwable $exception) {
            Log::warning('Chatbot provider request failed.', [
                'provider' => $provider,
                'model' => trim($model),
                'exception' => $exception::class,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Le service de discussion est temporairement indisponible. Veuillez réessayer.',
            ], 503);
        }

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
}
