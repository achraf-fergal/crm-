<?php

namespace App\Services\Chatbot\Rag;

use InvalidArgumentException;
use Laravel\Ai\Embeddings;

class GeminiEmbeddingClient
{
    /**
     * @param  array<int, string>  $inputs
     * @return array<int, array<int, int|float>>
     */
    public function generate(array $inputs, int $dimensions, string $model, int $timeoutSeconds = 60): array
    {
        if ($inputs === [] || ! array_is_list($inputs)) {
            throw new InvalidArgumentException('Gemini embedding inputs must be a nonempty list.');
        }

        return Embeddings::for($inputs)
            ->dimensions($dimensions)
            ->timeout($timeoutSeconds)
            ->generate(provider: 'gemini', model: $model)
            ->embeddings;
    }
}
