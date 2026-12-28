<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\LocaleMiddleware;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserIsAdmin;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(LocaleMiddleware::class);
        $middleware->alias([
            'active.user' => EnsureUserIsActive::class,
            'admin' => EnsureUserIsAdmin::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'api/gupshup/webhook',
            'api/v1/whatsapp/webhook',
            'api/whatsapp/webhook',
            'gupshup/webhook',
            'v1/whatsapp/webhook',
            'whatsapp/webhook',
            'webhook/whatsapp',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
