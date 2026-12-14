<?php

namespace App\Observers;

use App\Jobs\DeactivateRagDocuments;
use App\Jobs\RefreshProjectRagChildren;
use App\Jobs\RefreshRagDocument;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use Illuminate\Support\Facades\DB;

class ProjectRagObserver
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
        $keys = $project->getAttribute('_rag_deleted_document_keys') ?? ['project:'.$project->getKey()];
        DB::afterCommit(function () use ($keys): void {
            DeactivateRagDocuments::dispatch($keys)->onConnection('database')->afterCommit();
        });
    }

    public function deleting(Project $project): void
    {
        $phaseIds = Phase::query()->where('project_id', $project->getKey())->orderBy('id')->pluck('id');
        $propertyIds = $phaseIds->isEmpty()
            ? collect()
            : Property::query()->whereIn('phase_id', $phaseIds)->orderBy('id')->pluck('id');
        $keys = ['project:'.$project->getKey()];
        foreach ($phaseIds as $phaseId) {
            $keys[] = 'phase:'.$phaseId;
        }
        foreach ($propertyIds as $propertyId) {
            $keys[] = 'property:'.$propertyId;
        }

        $project->setAttribute('_rag_deleted_document_keys', $keys);
    }

    private function refresh(Project $project): void
    {
        $projectId = (int) $project->getKey();
        DB::afterCommit(function () use ($projectId): void {
            RefreshRagDocument::dispatch('project:'.$projectId)->onConnection('database')->afterCommit();
            RefreshProjectRagChildren::dispatch($projectId)->onConnection('database')->afterCommit();
        });
    }
}
