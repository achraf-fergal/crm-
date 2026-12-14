<?php

namespace App\Jobs;

use App\Services\Chatbot\Rag\RagDocumentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DeactivateRagDocuments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @param list<string> $documentKeys */
    public function __construct(public readonly array $documentKeys) {}

    public function handle(RagDocumentService $documents): void
    {
        foreach (array_chunk($this->documentKeys, 100) as $documentKeys) {
            foreach ($documentKeys as $documentKey) {
                $documents->markInactive($documentKey);
            }
        }
    }
}
