<?php

namespace App\Console\Commands;

use App\Models\Rag\RagEmbeddingProfile;
use App\Services\Chatbot\Rag\GeminiEmbedding2InputFormatter;
use App\Services\Chatbot\Rag\GeminiEmbeddingClient;
use App\Services\Chatbot\Rag\RagEmbeddingProfileService;
use App\Services\Chatbot\Rag\RagEmbeddingResponseValidator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ChatbotRagValidateProfile extends Command
{
    protected $signature = 'chatbot:rag:validate-profile {--profile= : RAG profile key}';

    protected $description = 'Validate Gemini Embedding 2 with synthetic text and activate the validated profile.';

    public function handle(
        GeminiEmbeddingClient $client,
        GeminiEmbedding2InputFormatter $formatter,
        RagEmbeddingProfileService $profiles,
        RagEmbeddingResponseValidator $validator,
    ): int {
        try {
            $configuredProfileKey = config('chatbot-rag.gemini_embedding_2.profile_key');
            $profileKey = $this->option('profile') ?: $configuredProfileKey;
            $profile = RagEmbeddingProfile::query()->find($profileKey);
            if (! $profile && $profileKey === $configuredProfileKey) {
                $profile = $profiles->createCandidateProfile();
            }
            if (! $profile) {
                $this->error('The requested RAG profile does not exist.');

                return self::FAILURE;
            }

            if ($profile->status !== 'pending_validation') {
                $this->error('Only a pending profile can run the initial provider validation.');

                return self::FAILURE;
            }

            $profiles->validateConfiguration($profile->only([
                'profile_key', 'provider', 'model', 'model_version', 'dimensions', 'distance_metric',
                'input_format_version', 'query_format_version', 'document_format_version',
            ]));

            $configuration = config('chatbot-rag.gemini_embedding_2');
            $documentInput = $formatter->formatDocument(
                'Synthetic RAG validation document',
                'This synthetic content is used only to validate embedding dimensions.',
                $profile->document_format_version,
            );
            $queryInput = $formatter->formatQuery(
                'Find the synthetic RAG validation document.',
                $profile->query_format_version,
            );
            $vectors = $client->generate(
                [$documentInput, $queryInput],
                $profile->dimensions,
                $profile->model,
            );
            $validator->validate($vectors, 2, $profile->dimensions);

            $profiles->activateAfterValidation($profile->profile_key);
            $this->info("Gemini validation passed: 2 vectors at {$profile->dimensions} dimensions; profile activated.");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            Log::warning('RAG Gemini profile validation failed.', [
                'exception' => $exception::class,
            ]);
            $this->error('Gemini profile validation failed. Details were omitted to protect credentials and input text.');

            return self::FAILURE;
        }
    }
}
