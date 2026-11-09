<?php

namespace Tests\Feature;

use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_other_sessions_requires_password(): void
    {
        $user = User::factory()->create([
            'mfa_enabled' => false,
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
        ]);
        $this->actingAs($user);

        $response = $this->post(route('profile.logout-other-sessions'), [
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrorsIn('logoutOtherSessions', 'password');
    }

    public function test_logout_other_sessions_logs_out_other_active_sessions(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password'),
            'mfa_enabled' => false,
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
        ]);
        $this->actingAs($user);

        LoginHistory::create([
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'browser' => 'Chrome',
            'platform' => 'Windows',
            'device' => 'Desktop',
            'status' => 'Active',
            'login_at' => now(),
        ]);
        LoginHistory::create([
            'user_id' => $user->id,
            'ip_address' => '127.0.0.2',
            'browser' => 'Firefox',
            'platform' => 'Linux',
            'device' => 'Laptop',
            'status' => 'Active',
            'login_at' => now()->subMinutes(5),
        ]);

        $response = $this->post(route('profile.logout-other-sessions'), [
            'password' => 'password',
        ]);

        $response->assertRedirect()
            ->assertSessionHas('status', 'other-sessions-logged-out');

        $this->assertDatabaseHas('login_histories', [
            'user_id' => $user->id,
            'status' => 'Déconnecté',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'logout_other_sessions',
        ]);
    }
}
