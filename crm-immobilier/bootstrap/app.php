<?php

use App\Http\Middleware\CheckMaintenance;
use App\Http\Middleware\CheckTwoFactorAuthentication;
use App\Http\Middleware\UpdateUserActivity;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware): void {

$middleware->alias([

    'role' => RoleMiddleware::class,

    'permission' => PermissionMiddleware::class,

    'role_or_permission' => RoleOrPermissionMiddleware::class,

    'mfa' => CheckTwoFactorAuthentication::class,

    'maintenance' => CheckMaintenance::class,

    'account.active' => EnsureUserIsActive::class,

]);

    })

    ->withMiddleware(function ($middleware) {

        // Désactivé temporairement le middleware de maintenance personnalisé
        // pour éviter le blocage en local.
        $middleware->remove(PreventRequestsDuringMaintenance::class);

        $middleware->validateCsrfTokens(except: [
            'login',
        ]);

        $middleware->appendToGroup('web', [
            UpdateUserActivity::class,
        ]);

    })

    ->withExceptions(function (Exceptions $exceptions): void {

        //

    })

    ->create();
