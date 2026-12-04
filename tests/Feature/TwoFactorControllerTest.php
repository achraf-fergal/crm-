<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoFactorControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('security.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_index_displays_security_page(): void
    {
        $user = User::factory()->create([
            'mfa_enabled' => false,
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
        ]);
        $this->actingAs($user);

        $response = $this->get(route('security.index'));

        $response->assertOk();
    }
}
