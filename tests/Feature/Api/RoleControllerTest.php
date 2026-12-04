<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Guard utilisé pour l'utilisateur authentifié (correspond au provider users).
     */
    private const USER_GUARD = 'web';

    /**
     * Guard utilisé par Spatie Permission lors des requêtes Sanctum.
     */
    private const API_GUARD = 'sanctum';

    /**
     * Crée un utilisateur authentifié avec le rôle "Super Administrateur"
     * et les permissions nécessaires pour gérer les rôles.
     */
    private function apiUser(): array
    {
        $role = Role::firstOrCreate([
            'name' => 'Super Administrateur',
            'guard_name' => self::USER_GUARD,
        ]);

        $rolePermissions = [
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',
        ];

        foreach ($rolePermissions as $permissionName) {
            $permission = Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => self::USER_GUARD,
            ]);

            if (! $role->hasPermissionTo($permissionName, self::USER_GUARD)) {
                $role->givePermissionTo($permission);
            }
        }

        $user = User::factory()->create();
        $user->assignRole($role);

        $token = $user->createToken('crm-api')->plainTextToken;

        return ['Authorization' => 'Bearer '.$token];
    }

    private function createApiPermission(string $name, string $guard = self::API_GUARD): Permission
    {
        return Permission::firstOrCreate([
            'name' => $name,
            'guard_name' => $guard,
        ]);
    }

    public function test_index_returns_paginated_roles(): void
    {
        $headers = $this->apiUser();

        Role::create(['name' => 'Admin Test', 'guard_name' => self::USER_GUARD]);
        Role::create(['name' => 'User Test', 'guard_name' => self::USER_GUARD]);

        $response = $this->withHeaders($headers)->getJson('/api/roles');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data',
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ]);
    }

    public function test_store_creates_a_role_with_permissions(): void
    {
        $headers = $this->apiUser();

        $this->createApiPermission('clients.view');
        $this->createApiPermission('clients.create');

        $response = $this->withHeaders($headers)->postJson('/api/roles', [
            'name' => 'Nouveau Rôle',
            'permissions' => ['clients.view', 'clients.create'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Rôle ajouté avec succès.')
            ->assertJsonPath('data.name', 'Nouveau Rôle')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'name',
                    'guard_name',
                    'permissions',
                    'created_at',
                    'updated_at',
                ],
            ]);

        $this->assertDatabaseHas('roles', [
            'name' => 'Nouveau Rôle',
            'guard_name' => self::API_GUARD,
        ]);

        $role = Role::where('name', 'Nouveau Rôle')
            ->where('guard_name', self::API_GUARD)
            ->first();

        $this->assertTrue($role->hasPermissionTo('clients.view', self::API_GUARD));
        $this->assertTrue($role->hasPermissionTo('clients.create', self::API_GUARD));
    }

    public function test_show_returns_a_role(): void
    {
        $headers = $this->apiUser();

        $role = Role::create(['name' => 'Rôle Affiché', 'guard_name' => self::USER_GUARD]);
        $permission = $this->createApiPermission('clients.edit', self::USER_GUARD);
        $role->givePermissionTo($permission);

        $response = $this->withHeaders($headers)->getJson('/api/roles/'.$role->id);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Rôle Affiché')
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'name',
                    'guard_name',
                    'permissions',
                    'created_at',
                    'updated_at',
                ],
            ]);
    }

    public function test_update_modifies_a_role_and_its_permissions(): void
    {
        $headers = $this->apiUser();

        $role = Role::create(['name' => 'Ancien Nom', 'guard_name' => self::USER_GUARD]);
        $this->createApiPermission('clients.view', self::USER_GUARD);
        $this->createApiPermission('clients.delete', self::USER_GUARD);

        $response = $this->withHeaders($headers)->putJson('/api/roles/'.$role->id, [
            'name' => 'Nouveau Nom',
            'permissions' => ['clients.delete'],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Rôle modifié avec succès.')
            ->assertJsonPath('data.name', 'Nouveau Nom')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'name',
                    'guard_name',
                    'permissions',
                    'created_at',
                    'updated_at',
                ],
            ]);

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name' => 'Nouveau Nom',
            'guard_name' => self::USER_GUARD,
        ]);

        $this->assertDatabaseMissing('roles', [
            'id' => $role->id,
            'name' => 'Ancien Nom',
        ]);

        $role->refresh();
        $this->assertTrue($role->hasPermissionTo('clients.delete', self::USER_GUARD));
        $this->assertFalse($role->hasPermissionTo('clients.view', self::USER_GUARD));
    }

    public function test_destroy_deletes_a_role(): void
    {
        $headers = $this->apiUser();

        $role = Role::create(['name' => 'Rôle Supprimé', 'guard_name' => self::USER_GUARD]);

        $response = $this->withHeaders($headers)->deleteJson('/api/roles/'.$role->id);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Rôle supprimé.')
            ->assertJsonStructure([
                'success',
                'message',
            ]);

        $this->assertDatabaseMissing('roles', [
            'id' => $role->id,
        ]);
    }
}
