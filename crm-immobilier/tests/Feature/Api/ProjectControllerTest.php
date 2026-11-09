<?php

namespace Tests\Feature\Api;

use App\Models\Phase;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ProjectControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Crée un utilisateur authentifié avec le rôle Super Administrateur.
     * Retourne le header Authorization Bearer Sanctum.
     */
    private function apiUser(): array
    {
        $guard = 'web';

        $role = Role::firstOrCreate([
            'name' => 'Super Administrateur',
            'guard_name' => $guard,
        ]);

        $permissions = [
            'projects.view',
            'projects.create',
            'projects.edit',
            'projects.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => $guard,
            ]);
        }

        $role->syncPermissions($permissions);

        $user = User::factory()->create();
        $user->assignRole($role);

        $token = $user->createToken('test-token')->plainTextToken;

        return ['Authorization' => 'Bearer '.$token];
    }

    public function test_can_list_projects(): void
    {
        Project::factory()->count(3)->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/projects');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'reference',
                        'label',
                        'opening_date',
                        'address',
                        'city',
                        'description',
                        'status',
                        'created_at',
                        'updated_at',
                    ],
                ],
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ]);
    }

    public function test_can_search_projects(): void
    {
        $project = Project::factory()->create(['city' => 'Casablanca']);
        Project::factory()->count(2)->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/projects?search=Casablanca');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $project->id);
    }

    public function test_can_create_project(): void
    {
        $payload = [
            'reference' => 'PRJ-000123',
            'label' => 'Résidence Les Oliviers',
            'opening_date' => '2025-06-15',
            'address' => '12 Rue de la Paix',
            'city' => 'Rabat',
            'description' => 'Un projet résidentiel de standing.',
            'status' => true,
        ];

        $response = $this->withHeaders($this->apiUser())
            ->postJson('/api/projects', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Projet créé avec succès.')
            ->assertJsonPath('data.reference', $payload['reference'])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'reference',
                    'label',
                    'opening_date',
                    'address',
                    'city',
                    'description',
                    'status',
                    'phases',
                    'created_at',
                    'updated_at',
                ],
            ]);

        $this->assertDatabaseHas('projects', [
            'reference' => $payload['reference'],
            'label' => $payload['label'],
            'city' => $payload['city'],
            'status' => 1,
        ]);
    }

    public function test_can_show_project(): void
    {
        $project = Project::factory()
            ->has(Phase::factory()->count(2))
            ->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson("/api/projects/{$project->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $project->id)
            ->assertJsonPath('data.reference', $project->reference)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'reference',
                    'label',
                    'opening_date',
                    'address',
                    'city',
                    'description',
                    'status',
                    'phases',
                    'created_at',
                    'updated_at',
                ],
            ]);

        $this->assertCount(2, $response->json('data.phases'));
    }

    public function test_can_update_project(): void
    {
        $project = Project::factory()->create();

        $payload = [
            'reference' => $project->reference,
            'label' => 'Résidence Les Pins',
            'opening_date' => $project->opening_date->toDateString(),
            'address' => '45 Avenue Hassan II',
            'city' => 'Marrakech',
            'description' => 'Description mise à jour.',
            'status' => false,
        ];

        $response = $this->withHeaders($this->apiUser())
            ->putJson("/api/projects/{$project->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Projet modifié avec succès.')
            ->assertJsonPath('data.label', $payload['label'])
            ->assertJsonPath('data.city', $payload['city'])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'reference',
                    'label',
                    'opening_date',
                    'address',
                    'city',
                    'description',
                    'status',
                    'phases',
                    'created_at',
                    'updated_at',
                ],
            ]);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'label' => $payload['label'],
            'city' => $payload['city'],
            'status' => 0,
        ]);
    }

    public function test_can_delete_project(): void
    {
        $project = Project::factory()->create();

        $response = $this->withHeaders($this->apiUser())
            ->deleteJson("/api/projects/{$project->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Projet supprimé avec succès.')
            ->assertJsonStructure([
                'success',
                'message',
            ]);

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
        ]);
    }
}
