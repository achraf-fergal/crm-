<?php

namespace App\Jobs;

use App\Services\Chatbot\Rag\RagDocumentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use InvalidArgumentException;

class DeactivateRagDocuments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const MAX_DOCUMENT_KEYS = 100;

    public int $tries = 3;

    /** @param list<string> $documentKeys */
    public function __construct(public readonly array $documentKeys)
    {
        if (count($documentKeys) > self::MAX_DOCUMENT_KEYS) {
            throw new InvalidArgumentException('A deactivation job may contain at most 100 document keys.');
        }
    }

    public function handle(RagDocumentService $documents): void
    {
        foreach ($this->documentKeys as $documentKey) {
            $documents->markInactive($documentKey);
        }
    }
}
