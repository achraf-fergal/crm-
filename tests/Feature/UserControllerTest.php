<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('users.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_index(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('users.index'));

        $response->assertForbidden();
    }

    public function test_index_displays_users(): void
    {
        $this->actingAsSuperAdmin();
        User::factory()->count(3)->create();

        $response = $this->get(route('users.index'));

        $response->assertOk();
    }

    public function test_index_can_search_users(): void
    {
        $this->actingAsSuperAdmin();
        User::factory()->create(['name' => 'Jean Dupont', 'email' => 'jean@example.com']);
        User::factory()->create(['name' => 'Marie Durand', 'email' => 'marie@example.com']);

        $response = $this->get(route('users.index', ['search' => 'Dupont']));

        $response->assertOk()
            ->assertSee('Jean Dupont')
            ->assertDontSee('Marie Durand');
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->get(route('users.create'));

        $response->assertOk();
    }

    public function test_store_creates_user(): void
    {
        $this->actingAsSuperAdmin();
        $role = Role::where('name', 'Commercial')->first();

        $payload = [
            'name' => 'Nouvel Utilisateur',
            'email' => 'nouvel@example.com',
            'phone' => '0123456789',
            'address' => '10 rue du Test',
            'birth_date' => '1990-05-15',
            'gender' => 'Homme',
            'status' => '1',
            'role' => $role->name,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->post(route('users.store'), $payload);

        $response->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'nouvel@example.com',
            'name' => 'Nouvel Utilisateur',
            'status' => true,
        ]);

        $user = User::where('email', 'nouvel@example.com')->first();
        $this->assertTrue($user->hasRole($role));
        $this->assertTrue(Hash::check('password123', $user->password));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user_created',
        ]);
    }

    public function test_store_can_upload_avatar(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('L\'extension GD n\'est pas installée.');
        }

        Storage::fake('public');
        $this->actingAsSuperAdmin();
        $role = Role::where('name', 'Commercial')->first();

        $avatar = UploadedFile::fake()->image('avatar.jpg', 100, 100);

        $response = $this->post(route('users.store'), [
            'name' => 'Avatar User',
            'email' => 'avatar@example.com',
            'status' => '1',
            'role' => $role->name,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'avatar' => $avatar,
        ]);

        $response->assertRedirect(route('users.index'));

        $user = User::where('email', 'avatar@example.com')->first();
        Storage::disk('public')->assertExists($user->avatar);
    }

    public function test_store_requires_name_email_password_and_role(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->post(route('users.store'), [
            'status' => '1',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'password', 'role']);
    }

    public function test_show_displays_user(): void
    {
        $this->actingAsSuperAdmin();
        $user = User::factory()->create();

        $response = $this->get(route('users.show', $user));

        $response->assertOk()
            ->assertSee($user->name);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        $user = User::factory()->create();

        $response = $this->get(route('users.edit', $user));

        $response->assertOk()
            ->assertSee($user->name);
    }

    public function test_update_modifies_user(): void
    {
        $this->actingAsSuperAdmin();
        $user = User::factory()->create(['name' => 'Old Name']);
        $newRole = Role::where('name', 'Administrateur')->first();

        $payload = [
            'name' => 'Updated Name',
            'email' => $user->email,
            'phone' => '0987654321',
            'address' => 'Nouvelle adresse',
            'birth_date' => '1985-10-20',
            'gender' => 'Femme',
            'status' => '0',
            'role' => $newRole->name,
        ];

        $response = $this->put(route('users.update', $user), $payload);

        $response->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'status' => false,
        ]);

        $user->refresh();
        $this->assertTrue($user->hasRole($newRole));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user_updated',
        ]);
    }

    public function test_update_can_change_password(): void
    {
        $this->actingAsSuperAdmin();
        $user = User::factory()->create();

        $this->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'status' => '1',
            'role' => Role::where('name', 'Commercial')->first()->name,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $user->refresh();
        $this->assertTrue(Hash::check('newpassword123', $user->password));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'password_changed',
        ]);
    }

    public function test_destroy_deletes_user(): void
    {
        $this->actingAsSuperAdmin();
        $user = User::factory()->create();

        $response = $this->delete(route('users.destroy', $user));

        $response->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user_deleted',
        ]);
    }

    public function test_enable_mfa_requires_mfa_manage_permission(): void
    {
        $this->actingAsRestrictedUser(['users.view']);
        $user = User::factory()->create();

        $response = $this->patch(route('users.enableMfa', $user));

        $response->assertForbidden();
    }

    public function test_enable_mfa_enables_mfa_for_user(): void
    {
        $this->actingAsSuperAdmin();
        $user = User::factory()->create(['mfa_enabled' => false]);

        $response = $this->patch(route('users.enableMfa', $user));

        $response->assertRedirect();
        $this->assertTrue($user->fresh()->mfa_enabled);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'mfa_required',
        ]);
    }

    public function test_disable_mfa_disables_mfa_for_user(): void
    {
        $this->actingAsSuperAdmin();
        $user = User::factory()->create([
            'mfa_enabled' => true,
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt('codes'),
            'two_factor_confirmed_at' => now(),
        ]);

        $response = $this->patch(route('users.disableMfa', $user));

        $response->assertRedirect();
        $user->refresh();
        $this->assertFalse($user->mfa_enabled);
        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_confirmed_at);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'mfa_disabled',
        ]);
    }

    public function test_user_without_create_permission_cannot_store(): void
    {
        $this->actingAsRestrictedUser(['users.view']);

        $response = $this->post(route('users.store'), [
            'name' => 'Test',
            'email' => 'test@example.com',
            'status' => '1',
            'role' => Role::where('name', 'Commercial')->first()->name,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertForbidden();
    }
}
