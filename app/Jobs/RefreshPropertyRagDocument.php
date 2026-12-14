<?php

namespace App\Jobs;

use App\Services\Chatbot\Rag\RagDocumentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RefreshPropertyRagDocument implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30];

    public function __construct(public readonly int $propertyId) {}

    public function handle(RagDocumentService $documents): void
    {
        (new RefreshRagDocument('property:'.$this->propertyId))->handle($documents);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Property RAG lifecycle refresh exhausted its retries.', [
            'property_id' => $this->propertyId,
            'exception_class' => $exception::class,
        ]);
    }
}
