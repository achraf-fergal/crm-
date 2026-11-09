<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('projects.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_index(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('projects.index'));

        $response->assertForbidden();
    }

    public function test_index_displays_projects(): void
    {
        $this->actingAsSuperAdmin();
        Project::factory()->count(3)->create();

        $response = $this->get(route('projects.index'));

        $response->assertOk();
    }

    public function test_index_can_search_projects(): void
    {
        $this->actingAsSuperAdmin();
        Project::factory()->create(['label' => 'Résidence du Lac']);
        Project::factory()->create(['label' => 'Les Jardins']);

        $response = $this->get(route('projects.index', ['search' => 'Lac']));

        $response->assertOk()
            ->assertSee('Résidence du Lac')
            ->assertDontSee('Les Jardins');
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->get(route('projects.create'));

        $response->assertOk();
    }

    public function test_store_creates_project(): void
    {
        $this->actingAsSuperAdmin();

        $payload = [
            'reference' => 'PRJ-TEST-001',
            'label' => 'Projet Test',
            'opening_date' => '2026-01-15',
            'address' => '12 rue du Test',
            'city' => 'Paris',
            'description' => 'Description du projet',
            'status' => '1',
            'is_published' => '0',
            'is_featured' => '0',
        ];

        $response = $this->post(route('projects.store'), $payload);

        $response->assertRedirect(route('projects.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('projects', [
            'reference' => 'PRJ-TEST-001',
            'label' => 'Projet Test',
            'city' => 'Paris',
            'status' => true,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'project_created',
        ]);
    }

    public function test_store_requires_reference_and_label(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->post(route('projects.store'), [
            'opening_date' => '2026-01-15',
            'address' => '12 rue du Test',
            'city' => 'Paris',
            'status' => '1',
        ]);

        $response->assertSessionHasErrors(['reference', 'label']);
    }

    public function test_show_displays_project(): void
    {
        $this->actingAsSuperAdmin();
        $project = Project::factory()->create();

        $response = $this->get(route('projects.show', $project));

        $response->assertOk()
            ->assertSee($project->label);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        $project = Project::factory()->create();

        $response = $this->get(route('projects.edit', $project));

        $response->assertOk()
            ->assertSee($project->label);
    }

    public function test_update_modifies_project(): void
    {
        $this->actingAsSuperAdmin();
        $project = Project::factory()->create(['label' => 'Old Label']);

        $payload = [
            'reference' => $project->reference,
            'label' => 'Updated Label',
            'opening_date' => $project->opening_date->format('Y-m-d'),
            'address' => 'Nouvelle adresse',
            'city' => 'Lyon',
            'description' => 'Updated description',
            'status' => '0',
            'is_published' => '0',
            'is_featured' => '0',
        ];

        $response = $this->put(route('projects.update', $project), $payload);

        $response->assertRedirect(route('projects.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'label' => 'Updated Label',
            'city' => 'Lyon',
            'status' => false,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'project_updated',
        ]);
    }

    public function test_destroy_deletes_project(): void
    {
        $this->actingAsSuperAdmin();
        $project = Project::factory()->create();

        $response = $this->delete(route('projects.destroy', $project));

        $response->assertRedirect(route('projects.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'project_deleted',
        ]);
    }

    public function test_user_without_create_permission_cannot_store(): void
    {
        $this->actingAsRestrictedUser(['projects.view']);

        $response = $this->post(route('projects.store'), [
            'reference' => 'PRJ-TEST-002',
            'label' => 'Test',
            'opening_date' => '2026-01-15',
            'address' => '12 rue du Test',
            'city' => 'Paris',
            'status' => '1',
        ]);

        $response->assertForbidden();
    }

    public function test_store_uploads_project_images_and_sets_first_as_cover(): void
    {
        Storage::fake('public');
        $this->actingAsSuperAdmin();

        $file = UploadedFile::fake()->create('projet.jpg', 100, 'image/jpeg');

        $payload = [
            'reference' => 'PRJ-IMAGE-001',
            'label' => 'Projet avec image',
            'opening_date' => '2026-01-15',
            'address' => '12 rue du Test',
            'city' => 'Paris',
            'description' => 'Description',
            'status' => '1',
            'is_published' => '0',
            'is_featured' => '0',
            'images' => [$file],
        ];

        $response = $this->post(route('projects.store'), $payload);

        $response->assertRedirect(route('projects.index'))
            ->assertSessionHas('success');

        $project = Project::where('reference', 'PRJ-IMAGE-001')->first();

        $this->assertCount(1, $project->images);
        $this->assertTrue($project->coverImage->is_cover);
        Storage::disk('public')->assertExists($project->images->first()->path);
    }

    public function test_update_can_delete_and_set_cover_image(): void
    {
        Storage::fake('public');
        $this->actingAsSuperAdmin();

        $project = Project::factory()->create();
        $image1 = ProjectImage::factory()->create(['project_id' => $project->id, 'is_cover' => true]);
        $image2 = ProjectImage::factory()->create(['project_id' => $project->id, 'is_cover' => false]);

        $payload = [
            'reference' => $project->reference,
            'label' => $project->label,
            'opening_date' => $project->opening_date->format('Y-m-d'),
            'address' => $project->address,
            'city' => $project->city,
            'status' => '1',
            'is_published' => '0',
            'is_featured' => '0',
            'delete_images' => [$image1->id],
            'cover_image_id' => $image2->id,
        ];

        $response = $this->put(route('projects.update', $project), $payload);

        $response->assertRedirect(route('projects.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('project_images', ['id' => $image1->id]);
        $this->assertDatabaseHas('project_images', [
            'id' => $image2->id,
            'is_cover' => true,
        ]);
    }

    public function test_destroy_deletes_project_images_from_storage(): void
    {
        Storage::fake('public');
        $this->actingAsSuperAdmin();

        $project = Project::factory()->create();
        $image = ProjectImage::factory()->create(['project_id' => $project->id]);

        Storage::disk('public')->put($image->path, 'content');

        $response = $this->delete(route('projects.destroy', $project));

        $response->assertRedirect(route('projects.index'))
            ->assertSessionHas('success');

        Storage::disk('public')->assertMissing($image->path);
        $this->assertDatabaseMissing('project_images', ['id' => $image->id]);
    }
}
