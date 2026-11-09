<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class MfaChallengeControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('mfa.challenge'));

        $response->assertRedirect(route('login'));
    }

    public function test_index_displays_challenge_page(): void
    {
        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey();

        $user = User::factory()->create([
            'mfa_enabled' => false,
            'two_factor_secret' => encrypt($secret),
            'two_factor_confirmed_at' => now(),
        ]);
        $this->actingAs($user);

        $response = $this->get(route('mfa.challenge'));

        $response->assertOk();
    }

    public function test_verify_with_valid_code_passes_mfa(): void
    {
        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey();

        $user = User::factory()->create([
            'mfa_enabled' => false,
            'two_factor_secret' => encrypt($secret),
            'two_factor_confirmed_at' => now(),
        ]);
        $this->actingAs($user);

        $code = $google2fa->getCurrentOtp($secret);

        $response = $this->post(route('mfa.verify'), [
            'code' => $code,
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue(session('mfa_passed'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'mfa_login_success',
        ]);
    }

    public function test_verify_with_invalid_code_fails(): void
    {
        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey();

        $user = User::factory()->create([
            'mfa_enabled' => false,
            'two_factor_secret' => encrypt($secret),
            'two_factor_confirmed_at' => now(),
        ]);
        $this->actingAs($user);

        $response = $this->post(route('mfa.verify'), [
            'code' => '000000',
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors('code');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'mfa_login_failed',
        ]);
    }

    public function test_verify_requires_six_digit_code(): void
    {
        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey();

        $user = User::factory()->create([
            'mfa_enabled' => false,
            'two_factor_secret' => encrypt($secret),
            'two_factor_confirmed_at' => now(),
        ]);
        $this->actingAs($user);

        $response = $this->post(route('mfa.verify'), [
            'code' => '123',
        ]);

        $response->assertSessionHasErrors('code');
    }
}
