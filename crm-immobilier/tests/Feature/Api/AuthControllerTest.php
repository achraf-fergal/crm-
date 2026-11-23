<?php

namespace Tests\Feature\Api;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_without_mfa(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password'),
            'mfa_enabled' => false,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonStructure(['token']);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => AuditLog::LOGIN_SUCCESS,
        ]);

        $this->assertDatabaseHas('login_histories', [
            'user_id' => $user->id,
            'status' => 'Active',
        ]);
    }

    public function test_login_with_mfa_enabled_returns_login_token(): void
    {
        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey();

        $user = User::factory()->create([
            'two_factor_confirmed_at' => now(),
            'password' => Hash::make('password'),
            'mfa_enabled' => true,
            'two_factor_secret' => encrypt($secret),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('mfa_required', true)
            ->assertJsonStructure(['login_token']);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => AuditLog::MFA_REQUIRED,
        ]);
    }
public function test_inactive_user_cannot_login(): void
{
    $user = User::factory()->create([
        'status' => false,
        'password' => Hash::make('password'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertUnprocessable();

    $this->assertCount(0, $user->fresh()->tokens);
}

public function test_required_mfa_without_configuration_does_not_issue_token(): void
{
    $user = User::factory()->create([
        'status' => true,
        'mfa_enabled' => true,
        'two_factor_secret' => null,
        'two_factor_confirmed_at' => null,
        'password' => Hash::make('password'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertForbidden()
        ->assertJsonPath('code', 'mfa_setup_required')
        ->assertJsonPath('mfa_setup_required', true);

    $this->assertCount(0, $user->fresh()->tokens);
}

public function test_user_configured_mfa_is_required_for_api_login(): void
{
    $google2fa = new Google2FA;
    $secret = $google2fa->generateSecretKey();

    $user = User::factory()->create([
        'mfa_enabled' => false,
        'two_factor_secret' => encrypt($secret),
        'two_factor_confirmed_at' => now(),
        'password' => Hash::make('password'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonPath('mfa_required', true)
        ->assertJsonStructure(['login_token']);

    $this->assertCount(0, $user->fresh()->tokens);
}
    public function test_mfa_verify_with_valid_code_returns_token(): void
    {
        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey();
        $code = $google2fa->getCurrentOtp($secret);

        $user = User::factory()->create([
            'two_factor_confirmed_at' => now(),
            'password' => Hash::make('password'),
            'mfa_enabled' => true,
            'two_factor_secret' => encrypt($secret),
        ]);

        $loginToken = 'test-login-token';
        Cache::put("mfa_login_{$loginToken}", $user->id, now()->addMinutes(5));

        $response = $this->postJson('/api/mfa/verify', [
            'login_token' => $loginToken,
            'code' => $code,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['token']);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => AuditLog::MFA_LOGIN_SUCCESS,
        ]);

        $this->assertDatabaseHas('login_histories', [
            'user_id' => $user->id,
            'status' => 'Active',
        ]);
    }

    public function test_mfa_verify_with_invalid_code_fails(): void
    {
        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey();

$user = User::factory()->create([
    'password' => Hash::make('password'),
    'mfa_enabled' => true,
    'two_factor_secret' => encrypt($secret),
    'two_factor_confirmed_at' => now(),
]);

        $loginToken = 'test-login-token';
        Cache::put("mfa_login_{$loginToken}", $user->id, now()->addMinutes(5));

        $response = $this->postJson('/api/mfa/verify', [
            'login_token' => $loginToken,
            'code' => '000000',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => AuditLog::MFA_LOGIN_FAILED,
        ]);
    }

    public function test_mfa_verify_with_expired_token_fails(): void
    {
        $response = $this->postJson('/api/mfa/verify', [
            'login_token' => 'invalid-token',
            'code' => '123456',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false);
    }

    public function test_login_with_invalid_credentials_fails(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertUnprocessable();

        $this->assertDatabaseHas('audit_logs', [
            'email' => $user->email,
            'action' => AuditLog::LOGIN_FAILED,
        ]);
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password'),
            'mfa_enabled' => false,
        ]);

        $login = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $token = $login->json('token');

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout');

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => AuditLog::LOGOUT,
        ]);

        $this->assertDatabaseHas('login_histories', [
            'user_id' => $user->id,
            'status' => 'Déconnecté',
        ]);

        $this->assertCount(0, $user->fresh()->tokens);
    }

    public function test_authenticated_user_can_fetch_me(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('crm-api')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/me');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', $user->email);
    }
    
}
