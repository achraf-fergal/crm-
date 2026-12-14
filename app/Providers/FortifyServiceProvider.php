<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The application owns its Breeze-style login, registration, password,
        // and confirmation endpoints. Fortify's MFA and Passkeys endpoints are
        // registered explicitly in routes/fortify.php to avoid hidden overlaps.
        Fortify::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);
        Fortify::twoFactorChallengeView('auth.fortify-two-factor-challenge');

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
        RateLimiter::for('api-login', function (Request $request) {
            $email = Str::transliterate(
                Str::lower((string) $request->input('email'))
            );

            return [
                Limit::perMinute(5)->by(
                    'api-login:'.$email.'|'.$request->ip()
                ),
                Limit::perMinute(20)->by(
                    'api-login-ip:'.$request->ip()
                ),
            ];
        });

        RateLimiter::for('api-mfa', function (Request $request) {
            $loginToken = (string) $request->input('login_token');

            return [
                Limit::perMinutes(5, 5)->by(
                    'api-mfa-token:'.hash('sha256', $loginToken).'|'.$request->ip()
                ),
                Limit::perMinute(20)->by(
                    'api-mfa-ip:'.$request->ip()
                ),
            ];
        });

        RateLimiter::for('mfa-challenge', function (Request $request) {
            $userId = $request->user()?->getAuthIdentifier() ?? 'guest';

            return [
                Limit::perMinutes(5, 5)->by(
                    'mfa-challenge-user:'.$userId
                ),
                Limit::perMinute(20)->by(
                    'mfa-challenge-ip:'.$request->ip()
                ),
            ];
        });
        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip()
            );
        });
    }
}
