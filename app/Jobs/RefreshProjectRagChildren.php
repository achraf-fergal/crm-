<?php

namespace App\Jobs;

use App\Models\Phase;
use App\Models\Property;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Paginates project descendants so a web request never creates an unbounded queue fanout. */
class RefreshProjectRagChildren implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    private const CHUNK_SIZE = 100;

    public function __construct(
        public readonly int $projectId,
        public readonly int $afterPhaseId = 0,
        public readonly int $afterPropertyId = 0,
        public readonly bool $phasesDone = false,
        public readonly bool $propertiesDone = false,
    ) {}

    public function handle(): void
    {
        $phases = $this->phasesDone ? collect() : Phase::query()->where('project_id', $this->projectId)->where('id', '>', $this->afterPhaseId)
            ->orderBy('id')->limit(self::CHUNK_SIZE)->pluck('id');
        $properties = $this->propertiesDone ? collect() : Property::query()->whereHas('phase', fn ($query) => $query->where('project_id', $this->projectId))
            ->where('id', '>', $this->afterPropertyId)->orderBy('id')->limit(self::CHUNK_SIZE)->pluck('id');

        foreach ($phases as $id) {
            RefreshRagDocument::dispatch('phase:'.$id)->onConnection('database');
        }
        foreach ($properties as $id) {
            RefreshPropertyRagDocument::dispatch((int) $id)->onConnection('database');
        }

        $phasesDone = $this->phasesDone || $phases->count() < self::CHUNK_SIZE;
        $propertiesDone = $this->propertiesDone || $properties->count() < self::CHUNK_SIZE;
        if (! $phasesDone || ! $propertiesDone) {
            self::dispatch(
                $this->projectId,
                $phases->count() === self::CHUNK_SIZE ? (int) $phases->last() : $this->afterPhaseId,
                $properties->count() === self::CHUNK_SIZE ? (int) $properties->last() : $this->afterPropertyId,
                $phasesDone,
                $propertiesDone,
            )->onConnection('database');
        }
    }
}
