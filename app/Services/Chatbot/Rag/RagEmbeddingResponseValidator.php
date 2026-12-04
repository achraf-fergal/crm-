<?php

namespace App\Services\Chatbot\Rag;

use InvalidArgumentException;

class RagEmbeddingResponseValidator
{
    /**
     * @param  array<int, mixed>  $vectors
     * @return array<int, array<int, int|float>>
     */
    public function validate(array $vectors, int $expectedCount, int $dimensions): array
    {
        if (count($vectors) !== $expectedCount) {
            throw new InvalidArgumentException('Gemini returned an unexpected embedding count.');
        }

        foreach ($vectors as $vector) {
            if (! is_array($vector) || count($vector) !== $dimensions) {
                throw new InvalidArgumentException('Gemini returned an embedding with an unexpected dimension.');
            }
            foreach ($vector as $value) {
                if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value)) {
                    throw new InvalidArgumentException('Gemini returned a non-finite or non-numeric embedding value.');
                }
            }
        }

        return $vectors;
    }
}
