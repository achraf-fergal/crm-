<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée un utilisateur avec le rôle "Super Administrateur" et retourne
     * le header Authorization Bearer pour Sanctum.
     */
    private function apiUser(): array
    {
        $superRole = Role::firstOrCreate(
            ['name' => 'Super Administrateur', 'guard_name' => 'web']
        );

        $permissions = [
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            'mfa.view',
            'mfa.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission, 'guard_name' => 'web']
            );
        }

        $superRole->givePermissionTo(Permission::all());

        $user = User::factory()->create();
        $user->assignRole($superRole);

        $token = $user->createToken('crm-api')->plainTextToken;

        return ['Authorization' => 'Bearer '.$token];
    }

    public function test_index_returns_paginated_users(): void
    {
        User::factory()->count(3)->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/users');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'email',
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

    public function test_store_creates_user_and_assigns_role(): void
    {
        Role::firstOrCreate(['name' => 'Commercial', 'guard_name' => 'web']);

        $payload = [
            'name' => 'Jean Dupont',
            'email' => 'jean.dupont@example.com',
            'phone' => '0123456789',
            'address' => '1 rue de Paris',
            'birth_date' => '1990-01-01',
            'gender' => 'Homme',
            'status' => true,
            'role' => 'Commercial',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->withHeaders($this->apiUser())
            ->postJson('/api/users', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Utilisateur ajouté avec succès.')
            ->assertJsonPath('data.email', 'jean.dupont@example.com')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'name',
                    'email',
                    'roles',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'jean.dupont@example.com',
            'name' => 'Jean Dupont',
        ]);

        $user = User::where('email', 'jean.dupont@example.com')->first();
        $this->assertTrue($user->hasRole('Commercial'));
    }

    public function test_show_returns_user_details(): void
    {
        $user = User::factory()->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/users/'.$user->id);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'name',
                    'email',
                    'roles',
                    'last_login_at',
                    'last_activity',
                    'created_at',
                    'updated_at',
                ],
            ]);
    }

    public function test_update_modifies_user(): void
    {
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'Commercial', 'guard_name' => 'web']);
        $user->assignRole($role);

        $payload = [
            'name' => 'Marie Martin',
            'email' => 'marie.martin@example.com',
            'phone' => '0987654321',
            'address' => '2 avenue de Lyon',
            'birth_date' => '1985-05-15',
            'gender' => 'Femme',
            'status' => true,
            'role' => 'Commercial',
        ];

        $response = $this->withHeaders($this->apiUser())
            ->putJson('/api/users/'.$user->id, $payload);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Utilisateur modifié avec succès.')
            ->assertJsonPath('data.name', 'Marie Martin')
            ->assertJsonPath('data.email', 'marie.martin@example.com');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Marie Martin',
            'email' => 'marie.martin@example.com',
        ]);
    }

    public function test_destroy_deletes_user(): void
    {
        $user = User::factory()->create();

        $response = $this->withHeaders($this->apiUser())
            ->deleteJson('/api/users/'.$user->id);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Utilisateur supprimé avec succès.');

        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
        ]);
    }

    public function test_enable_mfa_sets_mfa_enabled_to_true(): void
    {
        $user = User::factory()->create(['mfa_enabled' => false]);

        $response = $this->withHeaders($this->apiUser())
            ->postJson('/api/users/'.$user->id.'/enable-mfa');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'MFA obligatoire activé pour cet utilisateur');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'mfa_enabled' => true,
        ]);
    }

    public function test_disable_mfa_sets_mfa_enabled_to_false(): void
    {
        $user = User::factory()->create([
            'mfa_enabled' => true,
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt('codes'),
            'two_factor_confirmed_at' => now(),
        ]);

        $response = $this->withHeaders($this->apiUser())
            ->postJson('/api/users/'.$user->id.'/disable-mfa');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'MFA désactivé avec succès');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'mfa_enabled' => false,
        ]);

        $user->refresh();
        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);
        $this->assertNull($user->two_factor_confirmed_at);
    }
}
