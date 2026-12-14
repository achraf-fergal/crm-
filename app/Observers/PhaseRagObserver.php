<?php

namespace App\Observers;

use App\Jobs\DeactivateRagDocuments;
use App\Jobs\RefreshPhaseRagProperties;
use App\Jobs\RefreshRagDocument;
use App\Models\Phase;
use App\Models\Property;
use Illuminate\Support\Facades\DB;

class PhaseRagObserver
{
    private const RELEVANT_FIELDS = [
        'project_id',
        'reference',
        'name',
        'description',
        'status',
        'is_published',
        'published_at',
    ];

    public function created(Phase $phase): void
    {
        $this->refresh($phase);
    }

    public function updated(Phase $phase): void
    {
        if (! $phase->wasChanged(self::RELEVANT_FIELDS)) {
            return;
        }

        // The updated event runs before Eloquent syncs the model's originals.
        $previousProjectId = $phase->wasChanged('project_id')
            ? (int) $phase->getRawOriginal('project_id')
            : (int) $phase->project_id;

        $this->refresh($phase, $previousProjectId);
    }

    public function deleted(Phase $phase): void
    {
        $keys = ['phase:'.$phase->getKey()];
        foreach ($phase->getAttribute('_rag_deleted_property_ids') ?? [] as $propertyId) {
            $keys[] = 'property:'.$propertyId;
        }

        $projectId = $phase->getAttribute('_rag_deleted_project_id');
        DB::afterCommit(function () use ($keys, $projectId): void {
            DeactivateRagDocuments::dispatch($keys)->onConnection('database')->afterCommit();
            if ($projectId) {
                RefreshRagDocument::dispatch('project:'.$projectId)->onConnection('database')->afterCommit();
            }
        });
    }

    public function deleting(Phase $phase): void
    {
        $phase->setAttribute('_rag_deleted_property_ids', Property::query()
            ->where('phase_id', $phase->getKey())->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all());
        $phase->setAttribute('_rag_deleted_project_id', $phase->project_id ? (int) $phase->project_id : null);
    }

    private function refresh(
        Phase $phase,
        ?int $previousProjectId = null
    ): void {
        $projectIds = array_unique(array_filter([
            $previousProjectId,
            $phase->project_id
                ? (int) $phase->project_id
                : null,
        ]));

        $phaseId = (int) $phase->getKey();
        DB::afterCommit(function () use ($phaseId, $projectIds): void {
            RefreshRagDocument::dispatch('phase:'.$phaseId)
                ->onConnection('database')
                ->afterCommit();

            foreach ($projectIds as $projectId) {
                RefreshRagDocument::dispatch('project:'.$projectId)
                    ->onConnection('database')
                    ->afterCommit();
            }

            RefreshPhaseRagProperties::dispatch($phaseId)
                ->onConnection('database')
                ->afterCommit();
        });
    }
}
