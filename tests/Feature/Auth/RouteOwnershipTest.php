<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\MfaChallengeController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController;
use Laravel\Passkeys\Http\Controllers\PasskeyLoginController;
use Tests\TestCase;

class RouteOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_authentication_endpoints_have_one_application_owner(): void
    {
        $this->assertRouteAction('login', 'GET', AuthenticatedSessionController::class.'@create');
        $this->assertRouteAction('login', 'POST', AuthenticatedSessionController::class.'@store');
        $this->assertRouteAction('register', 'GET', RegisteredUserController::class.'@create');
        $this->assertRouteAction('register', 'POST', RegisteredUserController::class.'@store');
        $this->assertRouteAction('forgot-password', 'GET', PasswordResetLinkController::class.'@create');
        $this->assertRouteAction('forgot-password', 'POST', PasswordResetLinkController::class.'@store');
        $this->assertRouteAction('reset-password/{token}', 'GET', NewPasswordController::class.'@create');
        $this->assertRouteAction('reset-password', 'POST', NewPasswordController::class.'@store');
        $this->assertRouteAction('confirm-password', 'GET', ConfirmablePasswordController::class.'@show');
        $this->assertRouteAction('confirm-password', 'POST', ConfirmablePasswordController::class.'@store');
        $this->assertRouteAction('logout', 'POST', AuthenticatedSessionController::class.'@destroy');
    }

    public function test_password_confirmation_view_post_and_active_account_middleware_are_preserved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/confirm-password')->assertOk();
        $this->post('/confirm-password', ['password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertNotNull(session('auth.password_confirmed_at'));

        $inactive = User::factory()->create(['status' => false]);
        $this->actingAs($inactive)->get('/confirm-password')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_custom_mfa_and_fortify_two_factor_and_passkey_endpoints_remain_registered(): void
    {
        $this->assertRouteAction('mfa-challenge', 'GET', MfaChallengeController::class.'@index');
        $this->assertRouteAction('mfa-challenge', 'POST', MfaChallengeController::class.'@verify');
        $this->assertRouteAction('two-factor-challenge', 'GET', TwoFactorAuthenticatedSessionController::class.'@create');
        $this->assertRouteAction('two-factor-challenge', 'POST', TwoFactorAuthenticatedSessionController::class.'@store');

        $this->assertSame('passkeys/login/options', Route::getRoutes()->getByName('passkey.login-options')->uri());
        $this->assertSame(PasskeyLoginController::class.'@store', Route::getRoutes()->getByName('passkey.login')->getActionName());
        foreach ([
            'two-factor.enable', 'two-factor.confirm', 'two-factor.disable',
            'two-factor.qr-code', 'two-factor.secret-key', 'two-factor.recovery-codes',
            'two-factor.regenerate-recovery-codes', 'passkey.confirm-options',
            'passkey.confirm', 'passkey.registration-options', 'passkey.store', 'passkey.destroy',
        ] as $name) {
            $this->assertNotNull(Route::getRoutes()->getByName($name), "Missing Fortify endpoint [{$name}].");
            $this->assertContains('account.active', Route::getRoutes()->getByName($name)->gatherMiddleware());
        }
    }

    public function test_registered_route_names_are_unique(): void
    {
        $nameCounts = [];
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if ($name !== null && $name !== '') {
                $nameCounts[$name] = ($nameCounts[$name] ?? 0) + 1;
            }
        }

        $duplicates = array_keys(array_filter($nameCounts, static fn (int $count): bool => $count > 1));
        $this->assertSame([], $duplicates, 'Duplicate named routes: '.implode(', ', $duplicates));
    }

    private function assertRouteAction(string $uri, string $method, string $action): void
    {
        $matches = collect(Route::getRoutes())->filter(fn ($route): bool => $route->uri() === $uri
            && in_array($method, $route->methods(), true));

        $this->assertCount(1, $matches, "Expected exactly one {$method} route for [{$uri}].");
        $this->assertSame($action, $matches->first()->getActionName());
    }
}
