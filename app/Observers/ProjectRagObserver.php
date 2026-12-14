<?php

namespace App\Observers;

use App\Jobs\RefreshProjectRagChildren;
use App\Jobs\RefreshRagDocument;
use App\Models\Project;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class ProjectRagObserver implements ShouldHandleEventsAfterCommit
{
    private const RELEVANT_FIELDS = [
        'reference', 'label', 'city', 'address', 'description', 'status', 'is_published', 'published_at',
    ];

    public function created(Project $project): void
    {
        $this->refresh($project);
    }

    public function updated(Project $project): void
    {
        if ($project->wasChanged(self::RELEVANT_FIELDS)) {
            $this->refresh($project);
        }
    }

    public function deleted(Project $project): void
    {
        $this->refresh($project);
    }

    private function refresh(Project $project): void
    {
        RefreshRagDocument::dispatch('project:'.$project->getKey())->onConnection('database')->afterCommit();
        RefreshProjectRagChildren::dispatch((int) $project->getKey())->onConnection('database')->afterCommit();
    }
}
