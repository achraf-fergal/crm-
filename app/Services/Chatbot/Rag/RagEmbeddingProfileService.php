<?php

namespace App\Services\Chatbot\Rag;

use App\Models\Rag\RagEmbeddingProfile;
use InvalidArgumentException;
use RuntimeException;

class RagEmbeddingProfileService
{
    /**
     * Persist a candidate profile after structural validation only.
     * This does not prove that the remote provider accepts its dimensions.
     *
     * @param  array<string, mixed>|null  $configuration
     */
    public function createCandidateProfile(?array $configuration = null): RagEmbeddingProfile
    {
        $configuration ??= config('chatbot-rag.gemini_embedding_2', []);
        $validated = $this->validateConfiguration($configuration);
        $existing = RagEmbeddingProfile::query()->find($validated['profile_key']);

        if ($existing) {
            foreach ($validated as $key => $value) {
                if ($existing->getAttribute($key) !== $value) {
                    throw new RuntimeException('The configured RAG profile key already exists with different settings.');
                }
            }

            return $existing;
        }

        return RagEmbeddingProfile::query()->create([
            ...$validated,
            'status' => 'pending_validation',
        ]);
    }

    /**
     * Validate local configuration without contacting Gemini.
     *
     * @param  array<string, mixed>  $configuration
     * @return array{profile_key: string, provider: string, model: string, model_version: string, dimensions: int, input_format_version: string, query_format_version: string, document_format_version: string}
     */
    public function validateConfiguration(array $configuration): array
    {
        $expectedVersions = [
            'input_format_version' => GeminiEmbedding2InputFormatter::INPUT_FORMAT_VERSION,
            'query_format_version' => GeminiEmbedding2InputFormatter::QUERY_FORMAT_VERSION,
            'document_format_version' => GeminiEmbedding2InputFormatter::DOCUMENT_FORMAT_VERSION,
        ];

        foreach (['profile_key', 'model_version'] as $field) {
            if (! is_string($configuration[$field] ?? null) || trim($configuration[$field]) === '') {
                throw new InvalidArgumentException("RAG profile {$field} must be a nonempty string.");
            }
        }

        if (($configuration['provider'] ?? null) !== 'gemini'
            || ($configuration['model'] ?? null) !== 'gemini-embedding-2') {
            throw new InvalidArgumentException('RAG profile must use the configured Gemini Embedding 2 model.');
        }

        $dimensions = $configuration['dimensions'] ?? null;
        if (! is_int($dimensions) || $dimensions < 128 || $dimensions > 3072) {
            throw new InvalidArgumentException('Gemini Embedding 2 dimensions must be an integer from 128 through 3072.');
        }

        foreach ($expectedVersions as $field => $expectedVersion) {
            if (($configuration[$field] ?? null) !== $expectedVersion) {
                throw new InvalidArgumentException("RAG profile {$field} is unsupported.");
            }
        }

        return [
            'profile_key' => $configuration['profile_key'],
            'provider' => 'gemini',
            'model' => 'gemini-embedding-2',
            'model_version' => $configuration['model_version'],
            'dimensions' => $dimensions,
            ...$expectedVersions,
        ];
    }
}
