<?php

namespace Tests\Feature;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProjectWidePropertyReferenceTest extends TestCase
{
    use RefreshDatabase;

    private function propertyPayload(Phase $phase, string $reference): array
    {
        return [
            'phase_id' => $phase->id,
            'property_type_id' => PropertyType::query()->where('name', 'Appartement')->value('id')
                ?? PropertyType::factory()->create(['name' => 'Appartement', 'status' => true])->id,
            'property_status_id' => PropertyStatus::query()->where('code', 'available')->value('id')
                ?? PropertyStatus::factory()->available()->create()->id,
            'reference' => $reference,
            'title' => 'Reference scope test',
            'surface' => 60,
            'price' => 500000,
        ];
    }

    public function test_manual_property_create_allows_same_reference_in_a_different_project(): void
    {
        $this->actingAsSuperAdmin();

        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();
        $phaseA = Phase::factory()->create(['project_id' => $projectA->id]);
        $phaseB = Phase::factory()->create(['project_id' => $projectB->id]);

        $this->post(route('properties.store'), $this->propertyPayload($phaseA, 'REUSE-01'))
            ->assertRedirect(route('properties.index'));
        $this->post(route('properties.store'), $this->propertyPayload($phaseB, 'REUSE-01'))
            ->assertRedirect(route('properties.index'));

        $this->assertSame(2, Property::where('reference', 'REUSE-01')->count());
    }

    public function test_manual_property_create_rejects_same_reference_in_another_phase_of_project(): void
    {
        $this->actingAsSuperAdmin();

        $project = Project::factory()->create();
        $phaseA = Phase::factory()->create(['project_id' => $project->id]);
        $phaseB = Phase::factory()->create(['project_id' => $project->id]);
        Property::factory()->create(['phase_id' => $phaseA->id, 'reference' => 'CASE-01']);

        $response = $this->post(route('properties.store'), $this->propertyPayload($phaseB, '  case-01  '));

        $response->assertSessionHasErrors('reference');
        $this->assertSame(1, Property::whereRaw('LOWER(TRIM(reference)) = ?', ['case-01'])->count());
    }

    public function test_manual_property_create_rejects_same_reference_in_same_phase(): void
    {
        $this->actingAsSuperAdmin();

        $phase = Phase::factory()->create();
        Property::factory()->create(['phase_id' => $phase->id, 'reference' => 'SAME-01']);

        $this->post(route('properties.store'), $this->propertyPayload($phase, 'SAME-01'))
            ->assertSessionHasErrors('reference');
        $this->assertSame(1, Property::where('reference', 'SAME-01')->count());
    }

    public function test_phase_update_rejects_only_moves_that_conflict_in_destination_project(): void
    {
        $this->actingAsSuperAdmin();

        $source = Project::factory()->create();
        $destination = Project::factory()->create();
        $movingPhase = Phase::factory()->create(['project_id' => $source->id]);
        $destinationPhase = Phase::factory()->create(['project_id' => $destination->id]);
        $type = PropertyType::factory()->create();
        $status = PropertyStatus::factory()->available()->create();

        Property::factory()->create([
            'phase_id' => $movingPhase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'MOVE-APP-01',
        ]);
        Property::factory()->create([
            'phase_id' => $destinationPhase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'move-app-01',
        ]);

        $this->put(route('phases.update', $movingPhase), [
            'project_id' => $destination->id,
            'reference' => $movingPhase->reference,
            'name' => $movingPhase->name,
            'description' => $movingPhase->description,
            'status' => '1',
        ])->assertSessionHasErrors('project_id');

        $this->assertSame($source->id, (int) $movingPhase->fresh()->project_id);
    }

    public function test_sqlite_trigger_blocks_direct_cross_phase_duplicate_insert(): void
    {
        $phaseA = Phase::factory()->create();
        $phaseB = Phase::factory()->create(['project_id' => $phaseA->project_id]);
        $existing = Property::factory()->create(['phase_id' => $phaseA->id, 'reference' => 'DIRECT-01']);

        try {
            DB::table('properties')->insert([
                'phase_id' => $phaseB->id,
                'property_type_id' => $existing->property_type_id,
                'property_status_id' => $existing->property_status_id,
                'reference' => ' direct-01 ',
                'title' => 'Direct duplicate',
                'surface' => 50,
                'price' => 100000,
                'is_published' => false,
                'is_featured' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('The SQLite trigger should reject a normalized duplicate reference.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('property_reference_not_unique_in_project', $exception->getMessage());
        }
    }

    public function test_sqlite_trigger_blocks_phase_reassignment_that_creates_a_conflict(): void
    {
        $source = Project::factory()->create();
        $destination = Project::factory()->create();
        $movingPhase = Phase::factory()->create(['project_id' => $source->id]);
        $destinationPhase = Phase::factory()->create(['project_id' => $destination->id]);
        $type = PropertyType::factory()->create();
        $status = PropertyStatus::factory()->available()->create();

        Property::factory()->create([
            'phase_id' => $movingPhase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'MOVE-01',
        ]);
        Property::factory()->create([
            'phase_id' => $destinationPhase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'move-01',
        ]);

        try {
            DB::table('phases')->where('id', $movingPhase->id)->update(['project_id' => $destination->id]);
            $this->fail('The SQLite trigger should reject this phase reassignment.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('phase_move_conflicts_with_project_property_reference', $exception->getMessage());
        }
    }
}