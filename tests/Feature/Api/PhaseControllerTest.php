<?php

namespace Tests\Feature\Api;

use App\Models\Phase;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PhaseControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée un utilisateur API authentifié avec le rôle Super Administrateur
     * et retourne le header Authorization Bearer.
     *
     * @return array<string, string>
     */
    private function apiUser(): array
    {
        $role = Role::firstOrCreate(
            ['name' => 'Super Administrateur', 'guard_name' => 'web']
        );

        $permissions = [
            'phases.view',
            'phases.create',
            'phases.edit',
            'phases.delete',
        ];

        foreach ($permissions as $permission) {
            $role->givePermissionTo(Permission::firstOrCreate(
                ['name' => $permission, 'guard_name' => 'web']
            ));
        }

        $user = User::factory()->create();
        $user->assignRole($role);

        $token = $user->createToken('crm-api')->plainTextToken;

        return ['Authorization' => "Bearer {$token}"];
    }

    public function test_index_returns_paginated_phases(): void
    {
        Phase::factory()->count(3)->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/phases');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'reference',
                        'name',
                        'description',
                        'status',
                        'project',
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

    public function test_store_creates_a_phase(): void
    {
        $project = Project::factory()->create();

        $payload = [
            'project_id' => $project->id,
            'reference' => 'PHS-TEST-001',
            'name' => 'Tranche test',
            'description' => 'Description de la tranche test.',
            'status' => true,
        ];

        $response = $this->withHeaders($this->apiUser())
            ->postJson('/api/phases', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Tranche créée avec succès.')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'reference',
                    'name',
                    'description',
                    'status',
                    'project',
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJsonPath('data.reference', 'PHS-TEST-001')
            ->assertJsonPath('data.name', 'Tranche test');

        $this->assertDatabaseHas('phases', [
            'project_id' => $project->id,
            'reference' => 'PHS-TEST-001',
            'name' => 'Tranche test',
            'status' => 1,
        ]);
    }

    public function test_show_returns_a_single_phase(): void
    {
        $phase = Phase::factory()->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson("/api/phases/{$phase->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $phase->id)
            ->assertJsonPath('data.reference', $phase->reference)
            ->assertJsonPath('data.name', $phase->name)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'reference',
                    'name',
                    'description',
                    'status',
                    'project',
                    'created_at',
                    'updated_at',
                ],
            ]);
    }

    public function test_update_modifies_a_phase(): void
    {
        $phase = Phase::factory()->create();
        $newProject = Project::factory()->create();

        $payload = [
            'project_id' => $newProject->id,
            'reference' => 'PHS-UPDATED-001',
            'name' => 'Tranche mise à jour',
            'description' => 'Nouvelle description.',
            'status' => false,
        ];

        $response = $this->withHeaders($this->apiUser())
            ->putJson("/api/phases/{$phase->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Tranche modifiée avec succès.')
            ->assertJsonPath('data.reference', 'PHS-UPDATED-001')
            ->assertJsonPath('data.name', 'Tranche mise à jour')
            ->assertJsonPath('data.status', false);

        $this->assertDatabaseHas('phases', [
            'id' => $phase->id,
            'project_id' => $newProject->id,
            'reference' => 'PHS-UPDATED-001',
            'name' => 'Tranche mise à jour',
            'status' => 0,
        ]);
    }

    public function test_destroy_deletes_a_phase(): void
    {
        $phase = Phase::factory()->create();

        $response = $this->withHeaders($this->apiUser())
            ->deleteJson("/api/phases/{$phase->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Tranche supprimée avec succès.')
            ->assertJsonStructure([
                'success',
                'message',
            ]);

        $this->assertDatabaseMissing('phases', [
            'id' => $phase->id,
        ]);
    }
}
