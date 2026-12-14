<?php

namespace App\Jobs;

use App\Models\Rag\RagEmbeddingProfile;
use App\Services\Chatbot\Rag\RagDocumentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class RefreshRagDocument implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30];

    public function __construct(public readonly string $documentKey) {}

    public function handle(RagDocumentService $documents): void
    {
        $profile = RagEmbeddingProfile::query()->where('status', 'active')->orderByDesc('updated_at')->first();
        if (! $profile) {
            throw new \RuntimeException('RAG lifecycle refresh cannot run without an active embedding profile.');
        }

        $document = $documents->upsertCurrentCandidate($this->documentKey, $profile->profile_key, retryFailed: true);
        if (! $document) {
            return;
        }
        if ($document?->index_status === 'pending') {
            $exitCode = Artisan::call('chatbot:rag:embed', [
                '--document' => $this->documentKey, '--limit' => 1, '--batch-size' => 1, '--retry-failed' => true,
            ]);
            if ($exitCode !== 0) {
                throw new \RuntimeException('The queued RAG document embedding did not complete successfully.');
            }
        }

        $document->refresh();
        if (! $document->is_eligible) {
            return;
        }
        $embedding = $document->embeddings()->where('profile_key', $profile->profile_key)->first();
        if ($document->index_status !== 'indexed'
            || ! $embedding
            || $embedding->status !== 'indexed'
            || $embedding->embedding === null
            || ! hash_equals((string) $document->embedding_input_hash, (string) $embedding->embedding_input_hash)) {
            throw new \RuntimeException('RAG lifecycle refresh finished without a valid indexed embedding.');
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('RAG lifecycle refresh exhausted its retries.', [
            'document_key' => $this->documentKey, 'exception_class' => $exception::class,
        ]);
    }
}
