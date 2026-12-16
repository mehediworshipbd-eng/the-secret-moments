<?php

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
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminAuth::class,
            'pagecache' => \App\Http\Middleware\PageCache::class,
        ]);
        $middleware->validateCsrfTokens(except: ['payment/sslcommerz/*', 'webhook/*', 'api/v1/newsletter', 'api/v1/cards', 'api/v1/cart/validate']);
        $middleware->redirectGuestsTo(fn () => route('account'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
