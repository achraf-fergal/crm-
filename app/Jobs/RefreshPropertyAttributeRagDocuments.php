<?php

namespace App\Jobs;

use App\Models\PropertyAttributeValue;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/** Walks an attribute's property references in bounded batches, queueing only one page at a time. */
class RefreshPropertyAttributeRagDocuments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    private const CHUNK_SIZE = 100;

    public function __construct(public readonly string $attributeKey, public readonly int $afterPropertyId = 0) {}

    public function handle(): void
    {
        $ids = PropertyAttributeValue::query()
            ->where('attribute_key', $this->attributeKey)
            ->where('property_id', '>', $this->afterPropertyId)
            ->orderBy('property_id')->limit(self::CHUNK_SIZE)->pluck('property_id');

        foreach ($ids as $id) {
            RefreshPropertyRagDocument::dispatch((int) $id)->onConnection('database');
        }

        if ($ids->count() === self::CHUNK_SIZE) {
            self::dispatch($this->attributeKey, (int) $ids->last())->onConnection('database');
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Property attribute RAG batch refresh exhausted its retries.', [
            'attribute_key' => $this->attributeKey,
            'after_property_id' => $this->afterPropertyId,
            'exception_class' => $exception::class,
        ]);
    }
}
