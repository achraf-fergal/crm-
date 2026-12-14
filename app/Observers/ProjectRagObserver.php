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
        $batches = $project->getAttribute('_rag_deleted_document_key_batches') ?? [['project:'.$project->getKey()]];
        foreach ($batches as $keys) {
            DB::afterCommit(function () use ($keys): void {
                DeactivateRagDocuments::dispatch($keys)->onConnection('database')->afterCommit();
            });
        }
    }

    public function deleting(Project $project): void
    {
        // Database cascades remove child rows before any queue worker can query them;
        // retain only bounded key batches until deleted() schedules after-commit jobs.
        $batches = [];
        $appendKey = function (string $key) use (&$batches): void {
            $last = array_key_last($batches);
            if ($last === null || count($batches[$last]) >= DeactivateRagDocuments::MAX_DOCUMENT_KEYS) {
                $batches[] = [];
                $last = array_key_last($batches);
            }

            $batches[$last][] = $key;
        };

        $appendKey('project:'.$project->getKey());
        Phase::query()->where('project_id', $project->getKey())->orderBy('id')->chunkById(100, function ($phases) use ($appendKey): void {
            $phaseIds = [];
            foreach ($phases as $phase) {
                $phaseIds[] = $phase->getKey();
                $appendKey('phase:'.$phase->getKey());
            }

            Property::query()->whereIn('phase_id', $phaseIds)->orderBy('id')->chunkById(100, function ($properties) use ($appendKey): void {
                foreach ($properties as $property) {
                    $appendKey('property:'.$property->getKey());
                }
            });
        });

        $project->setAttribute('_rag_deleted_document_key_batches', $batches);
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
