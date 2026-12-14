<?php

namespace Tests\Feature;

use App\Jobs\RefreshPhaseRagProperties;
use App\Jobs\RefreshProjectRagChildren;
use App\Jobs\RefreshPropertyRagDocument;
use App\Jobs\RefreshRagDocument;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Observers\PhaseRagObserver;
use App\Observers\ProjectRagObserver;
use App\Observers\PropertyRagObserver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RagLifecycleObserverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_observers_are_registered_and_property_create_and_relevant_updates_are_queued_after_commit(): void
    {
        $this->assertNotEmpty(Property::getEventDispatcher()->getListeners('eloquent.created: '.Property::class));
        $this->assertNotEmpty(Project::getEventDispatcher()->getListeners('eloquent.updated: '.Project::class));
        $this->assertNotEmpty(Phase::getEventDispatcher()->getListeners('eloquent.updated: '.Phase::class));

        $property = Property::factory()->create();
        Queue::assertPushed(RefreshPropertyRagDocument::class, fn ($job) => $job->propertyId === $property->id);
        Queue::fake();
        $property->update(['title' => 'Changed indexed title']);
        Queue::assertPushed(RefreshPropertyRagDocument::class, fn ($job) => $job->propertyId === $property->id);

        Queue::fake();
        $property->update(['price' => 123456]);
        Queue::assertNothingPushed();
    }

    public function test_project_and_phase_changes_refresh_their_documents_and_children(): void
    {
        $project = Project::factory()->create();
        $phase = Phase::factory()->create(['project_id' => $project->id]);
        $property = Property::factory()->create(['phase_id' => $phase->id]);

        Queue::fake();
        $project->update(['city' => 'Updated City']);
        Queue::assertPushed(RefreshRagDocument::class, fn ($job) => $job->documentKey === 'project:'.$project->id);
        Queue::assertPushed(RefreshProjectRagChildren::class, fn ($job) => $job->projectId === $project->id && $job->afterCommit);

        Queue::fake();
        (new RefreshProjectRagChildren((int) $project->id))->handle();
        Queue::assertPushed(RefreshRagDocument::class, fn ($job) => $job->documentKey === 'phase:'.$phase->id);
        Queue::assertPushed(RefreshPropertyRagDocument::class, fn ($job) => $job->propertyId === $property->id);

        Queue::fake();
        $phase->update(['description' => 'Updated phase description']);
        Queue::assertPushed(RefreshRagDocument::class, fn ($job) => $job->documentKey === 'phase:'.$phase->id);
        Queue::assertPushed(RefreshPhaseRagProperties::class, fn ($job) => $job->phaseId === $phase->id && $job->afterCommit);

        Queue::fake();
        (new RefreshPhaseRagProperties((int) $phase->id))->handle();
        Queue::assertPushed(RefreshPropertyRagDocument::class, fn ($job) => $job->propertyId === $property->id);
    }

    public function test_property_delete_and_ineligible_update_queue_document_revalidation(): void
    {
        $property = Property::factory()->create();
        Queue::fake();
        $property->update(['is_published' => false]);
        Queue::assertPushed(RefreshPropertyRagDocument::class, fn ($job) => $job->propertyId === $property->id);

        Queue::fake();
        $property->delete();
        Queue::assertPushed(RefreshPropertyRagDocument::class, fn ($job) => $job->propertyId === $property->id);
    }

    public function test_transaction_rollback_does_not_dispatch_lifecycle_jobs(): void
    {
        try {
            DB::transaction(function (): void {
                Property::factory()->create();
                throw new \RuntimeException('rollback');
            });
        } catch (\RuntimeException) {
            // Expected rollback.
        }

        Queue::assertNothingPushed();
    }
}
