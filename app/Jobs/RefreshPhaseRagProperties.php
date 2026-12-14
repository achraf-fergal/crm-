<?php

namespace App\Jobs;

use App\Models\Property;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RefreshPhaseRagProperties implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    private const CHUNK_SIZE = 100;

    public function __construct(public readonly int $phaseId, public readonly int $afterPropertyId = 0) {}

    public function handle(): void
    {
        $ids = Property::query()->where('phase_id', $this->phaseId)->where('id', '>', $this->afterPropertyId)
            ->orderBy('id')->limit(self::CHUNK_SIZE)->pluck('id');
        foreach ($ids as $id) {
            RefreshPropertyRagDocument::dispatch((int) $id)->onConnection('database');
        }
        if ($ids->count() === self::CHUNK_SIZE) {
            self::dispatch($this->phaseId, (int) $ids->last())->onConnection('database');
        }
    }
}
