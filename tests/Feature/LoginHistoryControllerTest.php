<?php

namespace Tests\Feature;

use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginHistoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('login-histories.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_history(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('login-histories.index'));

        $response->assertForbidden();
    }

    public function test_index_displays_login_history(): void
    {
        $this->actingAsSuperAdmin();
        $user = User::factory()->create();
        LoginHistory::create([
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'browser' => 'Chrome',
            'platform' => 'Windows',
            'device' => 'Desktop',
            'status' => 'Active',
            'login_at' => now(),
        ]);

        $response = $this->get(route('login-histories.index'));

        $response->assertOk();
    }

    public function test_index_can_search_login_history(): void
    {
        $this->actingAsSuperAdmin();
        $user1 = User::factory()->create(['name' => 'Jean Dupont']);
        $user2 = User::factory()->create(['name' => 'Marie Durand']);

        LoginHistory::create([
            'user_id' => $user1->id,
            'ip_address' => '192.168.1.1',
            'browser' => 'Firefox',
            'platform' => 'Linux',
            'device' => 'Laptop',
            'status' => 'Active',
            'login_at' => now(),
        ]);
        LoginHistory::create([
            'user_id' => $user2->id,
            'ip_address' => '10.0.0.1',
            'browser' => 'Safari',
            'platform' => 'macOS',
            'device' => 'Mobile',
            'status' => 'Déconnecté',
            'login_at' => now(),
        ]);

        $response = $this->get(route('login-histories.index', ['search' => 'Dupont']));

        $response->assertOk()
            ->assertSee('Jean Dupont')
            ->assertDontSee('Marie Durand');
    }
}
