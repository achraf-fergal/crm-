<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('roles.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_index(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('roles.index'));

        $response->assertForbidden();
    }

    public function test_index_displays_roles(): void
    {
        $this->actingAsSuperAdmin();
        Role::findOrCreate('Test Role', 'web');

        $response = $this->get(route('roles.index'));

        $response->assertOk();
    }

    public function test_index_can_search_roles(): void
    {
        $this->actingAsSuperAdmin();
        Role::findOrCreate('Manager Test', 'web');
        Role::findOrCreate('Assistant Test', 'web');

        $response = $this->get(route('roles.index', ['search' => 'Manager']));

        $response->assertOk()
            ->assertSee('Manager Test')
            ->assertDontSee('Assistant Test');
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->get(route('roles.create'));

        $response->assertOk();
    }

    public function test_store_creates_role_with_permissions(): void
    {
        $this->actingAsSuperAdmin();
        $perm1 = Permission::findOrCreate('roles.custom.one', 'web');
        $perm2 = Permission::findOrCreate('roles.custom.two', 'web');

        $response = $this->post(route('roles.store'), [
            'name' => 'New Role',
            'permissions' => [$perm1->name, $perm2->name],
        ]);

        $response->assertRedirect(route('roles.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('roles', [
            'name' => 'New Role',
            'guard_name' => 'web',
        ]);

        $role = Role::findByName('New Role', 'web');
        $this->assertTrue($role->hasPermissionTo($perm1));
        $this->assertTrue($role->hasPermissionTo($perm2));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'role_created',
        ]);
    }

    public function test_store_requires_unique_name(): void
    {
        $this->actingAsSuperAdmin();
        Role::findOrCreate('Unique Role', 'web');

        $response = $this->post(route('roles.store'), [
            'name' => 'Unique Role',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_show_displays_role(): void
    {
        $this->actingAsSuperAdmin();
        $role = Role::findOrCreate('Show Role', 'web');

        $response = $this->get(route('roles.show', $role->id));

        $response->assertOk()
            ->assertSee('Show Role');
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        $role = Role::findOrCreate('Edit Role', 'web');

        $response = $this->get(route('roles.edit', $role->id));

        $response->assertOk()
            ->assertSee('Edit Role');
    }

    public function test_update_modifies_role_and_permissions(): void
    {
        $this->actingAsSuperAdmin();
        $role = Role::findOrCreate('Old Role', 'web');
        $perm = Permission::findOrCreate('roles.updated.permission', 'web');

        $response = $this->put(route('roles.update', $role->id), [
            'name' => 'Updated Role',
            'permissions' => [$perm->name],
        ]);

        $response->assertRedirect(route('roles.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name' => 'Updated Role',
        ]);

        $role->refresh();
        $this->assertTrue($role->hasPermissionTo($perm));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'role_updated',
        ]);
    }

    public function test_destroy_deletes_role(): void
    {
        $this->actingAsSuperAdmin();
        $role = Role::findOrCreate('Delete Role', 'web');
        $roleId = $role->id;

        $response = $this->delete(route('roles.destroy', $role->id));

        $response->assertRedirect(route('roles.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('roles', [
            'id' => $roleId,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'role_deleted',
        ]);
    }

    public function test_user_without_create_permission_cannot_store(): void
    {
        $this->actingAsRestrictedUser(['roles.view']);

        $response = $this->post(route('roles.store'), [
            'name' => 'Forbidden Role',
        ]);

        $response->assertForbidden();
    }
}
