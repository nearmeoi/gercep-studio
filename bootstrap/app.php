<?php

use App\Http\Middleware\EnsureTutorialStep;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: [
            'gs_theme',
            'gs_mode',
        ]);

        $middleware->web(append: [
            SecurityHeaders::class,
        ]);

        $middleware->alias([
            'tutorial' => EnsureTutorialStep::class,
        ]);

        // Render, Cloudflare Tunnel, and most PaaS proxies terminate TLS.
        // Trust their forwarded headers so URLs, redirects, and secure cookies
        // use HTTPS. Restrict this if the app is ever exposed directly.
        $middleware->trustProxies(at: '*');

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('portal'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
