<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PermissionControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée un utilisateur authentifié avec le rôle Super Administrateur.
     */
    private function apiUser(): array
    {
        $role = Role::firstOrCreate([
            'name' => 'Super Administrateur',
            'guard_name' => 'web',
        ]);

        $permissions = [
            'permissions.view',
            'permissions.create',
            'permissions.edit',
            'permissions.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $role->givePermissionTo($permissions);

        $user = User::factory()->create();
        $user->assignRole($role);

        $token = $user->createToken('crm-api')->plainTextToken;

        return ['Authorization' => 'Bearer '.$token];
    }

    public function test_can_list_permissions(): void
    {
        Permission::create(['name' => 'test.view', 'guard_name' => 'web']);
        Permission::create(['name' => 'test.create', 'guard_name' => 'web']);

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/permissions');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'guard_name',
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

    public function test_can_create_permission(): void
    {
        $response = $this->withHeaders($this->apiUser())
            ->postJson('/api/permissions', [
                'name' => 'custom.permission.create',
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Permission ajoutée avec succès.')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'name',
                    'guard_name',
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJsonPath('data.name', 'custom.permission.create');

        $this->assertDatabaseHas('permissions', [
            'name' => 'custom.permission.create',
            'guard_name' => 'web',
        ]);
    }

    public function test_can_show_permission(): void
    {
        $permission = Permission::create([
            'name' => 'custom.permission.show',
            'guard_name' => 'web',
        ]);

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/permissions/'.$permission->id);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'custom.permission.show')
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'name',
                    'guard_name',
                    'created_at',
                    'updated_at',
                ],
            ]);
    }

    public function test_can_update_permission(): void
    {
        $permission = Permission::create([
            'name' => 'custom.permission.old',
            'guard_name' => 'web',
        ]);

        $response = $this->withHeaders($this->apiUser())
            ->putJson('/api/permissions/'.$permission->id, [
                'name' => 'custom.permission.updated',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Permission modifiée avec succès.')
            ->assertJsonPath('data.name', 'custom.permission.updated')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'name',
                    'guard_name',
                    'created_at',
                    'updated_at',
                ],
            ]);

        $this->assertDatabaseHas('permissions', [
            'id' => $permission->id,
            'name' => 'custom.permission.updated',
            'guard_name' => 'web',
        ]);
    }

    public function test_can_delete_permission(): void
    {
        $permission = Permission::create([
            'name' => 'custom.permission.delete',
            'guard_name' => 'web',
        ]);

        $response = $this->withHeaders($this->apiUser())
            ->deleteJson('/api/permissions/'.$permission->id);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Permission supprimée avec succès.')
            ->assertJsonStructure([
                'success',
                'message',
            ]);

        $this->assertDatabaseMissing('permissions', [
            'id' => $permission->id,
        ]);
    }
}
