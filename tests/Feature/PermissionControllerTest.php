<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PermissionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('permissions.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_index(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('permissions.index'));

        $response->assertForbidden();
    }

    public function test_index_displays_permissions(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->get(route('permissions.index'));

        $response->assertOk();
    }

    public function test_index_can_search_permissions(): void
    {
        $this->actingAsSuperAdmin();
        Permission::findOrCreate('zz-test-permission', 'web');
        Permission::findOrCreate('aa-other-permission', 'web');

        $response = $this->get(route('permissions.index', ['search' => 'zz-test']));

        $response->assertOk()
            ->assertSee('zz-test-permission');
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->get(route('permissions.create'));

        $response->assertOk();
    }

    public function test_store_creates_permission(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->post(route('permissions.store'), [
            'name' => 'test.custom.permission',
        ]);

        $response->assertRedirect(route('permissions.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('permissions', [
            'name' => 'test.custom.permission',
            'guard_name' => 'web',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'permission_created',
        ]);
    }

    public function test_store_requires_unique_name(): void
    {
        $this->actingAsSuperAdmin();
        Permission::findOrCreate('duplicate.permission', 'web');

        $response = $this->post(route('permissions.store'), [
            'name' => 'duplicate.permission',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_show_displays_permission(): void
    {
        $this->actingAsSuperAdmin();
        $permission = Permission::findOrCreate('show.permission', 'web');

        $response = $this->get(route('permissions.show', $permission->id));

        $response->assertOk()
            ->assertSee('show.permission');
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        $permission = Permission::findOrCreate('edit.permission', 'web');

        $response = $this->get(route('permissions.edit', $permission->id));

        $response->assertOk()
            ->assertSee('edit.permission');
    }

    public function test_update_modifies_permission(): void
    {
        $this->actingAsSuperAdmin();
        $permission = Permission::findOrCreate('old.permission.name', 'web');

        $response = $this->put(route('permissions.update', $permission->id), [
            'name' => 'new.permission.name',
        ]);

        $response->assertRedirect(route('permissions.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('permissions', [
            'id' => $permission->id,
            'name' => 'new.permission.name',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'permission_updated',
        ]);
    }

    public function test_destroy_deletes_permission(): void
    {
        $this->actingAsSuperAdmin();
        $permission = Permission::findOrCreate('delete.permission', 'web');

        $response = $this->delete(route('permissions.destroy', $permission->id));

        $response->assertRedirect(route('permissions.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('permissions', [
            'id' => $permission->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'permission_deleted',
        ]);
    }

    public function test_user_without_create_permission_cannot_store(): void
    {
        $this->actingAsRestrictedUser(['permissions.view']);

        $response = $this->post(route('permissions.store'), [
            'name' => 'forbidden.permission',
        ]);

        $response->assertForbidden();
    }
}
