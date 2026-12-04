<?php

namespace Tests\Traits;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

trait WithSuperAdmin
{
    /**
     * Seed the permissions and roles required by the web controllers.
     *
     * This is a no-op when migrations have not been run (e.g. tests that do
     * not use RefreshDatabase and do not touch the database).
     */
    protected function setUpPermissions(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $this->seed([
            // Les permissions sont créées par la migration.
            // Ce seeder crée uniquement les rôles.
            RolePermissionSeeder::class,
        ]);
    }

    /**
     * Create a Super Administrateur user (MFA disabled).
     */
    protected function superAdmin(array $attributes = []): User
    {
        $role = Role::where('name', 'Super Administrateur')
            ->where('guard_name', 'web')
            ->first();

        if (! $role) {
            // The seeders should have created it, but keep a fallback
            // so tests can still run if a subset of seeders is used.
            $role = Role::findOrCreate('Super Administrateur', 'web');
        }

        $user = User::factory()->create(array_merge([
            'name' => 'Super Administrateur',
            'email' => 'super.admin@example.com',
            'password' => Hash::make('password'),
            'mfa_enabled' => false,
            'status' => true,
        ], $attributes));

        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }

        return $user;
    }

    /**
     * Authenticate as a Super Administrateur user.
     */
    protected function actingAsSuperAdmin(array $attributes = []): User
    {
        $user = $this->superAdmin($attributes);
        $this->actingAs($user);

        return $user;
    }

    /**
     * Authenticate as a user with only the given permissions.
     */
    protected function actingAsRestrictedUser(array $permissions, array $attributes = []): User
    {
        $role = Role::findOrCreate('Restricted User', 'web');
        $role->syncPermissions($permissions);

        $user = User::factory()->create(array_merge([
            'name' => 'Restricted User',
            'email' => 'restricted@example.com',
            'password' => Hash::make('password'),
            'mfa_enabled' => false,
            'status' => true,
        ], $attributes));

        $user->assignRole($role);
        $this->actingAs($user);

        return $user;
    }
}
