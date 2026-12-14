<?php

namespace App\Observers;

use App\Jobs\RefreshPhaseRagProperties;
use App\Jobs\RefreshRagDocument;
use App\Models\Phase;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class PhaseRagObserver implements ShouldHandleEventsAfterCommit
{
    private const RELEVANT_FIELDS = [
        'project_id', 'reference', 'name', 'description', 'status', 'is_published', 'published_at',
    ];

    public function created(Phase $phase): void
    {
        $this->refresh($phase);
    }

    public function updated(Phase $phase): void
    {
        if ($phase->wasChanged(self::RELEVANT_FIELDS)) {
            $this->refresh($phase);
        }
    }

    public function deleted(Phase $phase): void
    {
        $this->refresh($phase);
    }

    private function refresh(Phase $phase): void
    {
        RefreshRagDocument::dispatch('phase:'.$phase->getKey())->onConnection('database')->afterCommit();
        RefreshRagDocument::dispatch('project:'.$phase->project_id)->onConnection('database')->afterCommit();
        RefreshPhaseRagProperties::dispatch((int) $phase->getKey())->onConnection('database')->afterCommit();
    }
}
