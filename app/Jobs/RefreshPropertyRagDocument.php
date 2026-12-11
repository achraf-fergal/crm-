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

class RefreshPropertyRagDocument implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly int $propertyId) {}

    public function handle(RagDocumentService $documents): void
    {
        $profile = RagEmbeddingProfile::query()->where('status', 'active')->orderByDesc('updated_at')->first();
        if ($profile) {
            $documentKey = 'property:'.$this->propertyId;
            $document = $documents->upsertCurrentCandidate($documentKey, $profile->profile_key);
            if ($document?->index_status === 'pending') {
                $exitCode = Artisan::call('chatbot:rag:embed', [
                    '--document' => $documentKey,
                    '--limit' => 1,
                    '--batch-size' => 1,
                    '--retry-failed' => true,
                ]);
                if ($exitCode !== 0) {
                    throw new \RuntimeException('The queued property document embedding did not complete successfully.');
                }
            }
        }
    }
}
