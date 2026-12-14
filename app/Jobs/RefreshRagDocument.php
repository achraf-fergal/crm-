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

    public function __construct(public readonly string $documentKey) {}

    public function handle(RagDocumentService $documents): void
    {
        $profile = RagEmbeddingProfile::query()->where('status', 'active')->orderByDesc('updated_at')->first();
        if (! $profile) {
            Log::notice('RAG lifecycle refresh skipped because no active embedding profile exists.', ['document_key' => $this->documentKey]);
            return;
        }

        $document = $documents->upsertCurrentCandidate($this->documentKey, $profile->profile_key);
        if ($document?->index_status === 'pending') {
            $exitCode = Artisan::call('chatbot:rag:embed', [
                '--document' => $this->documentKey, '--limit' => 1, '--batch-size' => 1, '--retry-failed' => true,
            ]);
            if ($exitCode !== 0) {
                throw new \RuntimeException('The queued RAG document embedding did not complete successfully.');
            }
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('RAG lifecycle refresh exhausted its retries.', [
            'document_key' => $this->documentKey, 'exception_class' => $exception::class,
        ]);
    }
}
