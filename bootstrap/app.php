<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// Bootstrap Laravel app: configure routing, middleware, and exception handling
return Application::configure(basePath: dirname(__DIR__))
    // Register route files: web UI, REST API, artisan commands, and health check
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    // Attach middleware: SetLocale runs on every web request to handle language switching
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
        ]);
    })
    // Custom exception handling (extend here for special error pages or logging)
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
