<?php

use App\Http\Middleware\AdminSecureMiddleware;
use App\Http\Middleware\AuthenticateMobileToken;
use App\Http\Middleware\EnsureMedicalRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin.secure' => AdminSecureMiddleware::class,
            'medical.role' => EnsureMedicalRole::class,
            'mobile.auth' => AuthenticateMobileToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
