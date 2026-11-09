<?php

namespace Tests\Feature;

use App\Models\Phase;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('phases.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_index(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('phases.index'));

        $response->assertForbidden();
    }

    public function test_index_displays_phases(): void
    {
        $this->actingAsSuperAdmin();
        Phase::factory()->count(3)->create();

        $response = $this->get(route('phases.index'));

        $response->assertOk();
    }

    public function test_index_can_search_phases(): void
    {
        $this->actingAsSuperAdmin();
        $project = Project::factory()->create(['label' => 'Résidence Bleue']);
        $phase = Phase::factory()->create(['project_id' => $project->id, 'name' => 'Phase A']);
        Phase::factory()->create(['name' => 'Phase B']);

        $response = $this->get(route('phases.index', ['search' => 'Bleue']));

        $response->assertOk()
            ->assertSee($phase->name)
            ->assertDontSee('Phase B');
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->get(route('phases.create'));

        $response->assertOk();
    }

    public function test_store_creates_phase(): void
    {
        $this->actingAsSuperAdmin();
        $project = Project::factory()->create();

        $payload = [
            'project_id' => $project->id,
            'reference' => 'PHS-TEST-001',
            'name' => 'Phase Test',
            'description' => 'Description de la phase',
            'status' => '1',
        ];

        $response = $this->post(route('phases.store'), $payload);

        $response->assertRedirect(route('phases.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('phases', [
            'project_id' => $project->id,
            'reference' => 'PHS-TEST-001',
            'name' => 'Phase Test',
            'status' => true,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'phase_created',
        ]);
    }

    public function test_store_requires_project_id_and_reference(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->post(route('phases.store'), [
            'name' => 'Phase Test',
            'status' => '1',
        ]);

        $response->assertSessionHasErrors(['project_id', 'reference']);
    }

    public function test_show_displays_phase(): void
    {
        $this->actingAsSuperAdmin();
        $phase = Phase::factory()->create();

        $response = $this->get(route('phases.show', $phase));

        $response->assertOk()
            ->assertSee($phase->name);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        $phase = Phase::factory()->create();

        $response = $this->get(route('phases.edit', $phase));

        $response->assertOk()
            ->assertSee($phase->name);
    }

    public function test_update_modifies_phase(): void
    {
        $this->actingAsSuperAdmin();
        $phase = Phase::factory()->create(['name' => 'Old Phase']);
        $newProject = Project::factory()->create();

        $payload = [
            'project_id' => $newProject->id,
            'reference' => $phase->reference,
            'name' => 'Updated Phase',
            'description' => 'Updated description',
            'status' => '0',
        ];

        $response = $this->put(route('phases.update', $phase), $payload);

        $response->assertRedirect(route('phases.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('phases', [
            'id' => $phase->id,
            'project_id' => $newProject->id,
            'name' => 'Updated Phase',
            'status' => false,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'phase_updated',
        ]);
    }

    public function test_destroy_deletes_phase(): void
    {
        $this->actingAsSuperAdmin();
        $phase = Phase::factory()->create();

        $response = $this->delete(route('phases.destroy', $phase));

        $response->assertRedirect(route('phases.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('phases', [
            'id' => $phase->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'phase_deleted',
        ]);
    }

    public function test_user_without_create_permission_cannot_store(): void
    {
        $this->actingAsRestrictedUser(['phases.view']);
        $project = Project::factory()->create();

        $response = $this->post(route('phases.store'), [
            'project_id' => $project->id,
            'reference' => 'PHS-TEST-002',
            'name' => 'Test',
            'status' => '1',
        ]);

        $response->assertForbidden();
    }
}
