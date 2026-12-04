<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }
public function test_inactive_users_cannot_authenticate(): void
{
    $user = User::factory()->create([
        'status' => false,
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();

    $response->assertSessionHasErrors('email');
}
    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_manual_login_without_intended_redirects_to_dashboard(): void
    {
        $user = User::factory()->create();

        // Manual visit to /login
        $this->get('/login')->assertOk();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_login_with_return_to_redirects_to_intended_maquette_url(): void
    {
        $user = User::factory()->create();
        $targetUrl = 'http://127.0.0.1:8080/maquette/IM1A04';

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'return_to' => $targetUrl,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect($targetUrl);
    }

    public function test_login_view_renders_hidden_return_to_field(): void
    {
        $targetUrl = 'http://127.0.0.1:8080/maquette/IM1A04';

        $response = $this->withSession(['url.intended' => $targetUrl])->get('/login');

        $response->assertOk();
        $response->assertSee('name="return_to"', false);
        $response->assertSee(e($targetUrl), false);
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
