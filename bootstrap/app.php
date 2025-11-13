<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'outlet.member' => \App\Http\Middleware\EnsureUserInOutlet::class,
        ]);

        // Set authentication redirect for API
        $middleware->redirectGuestsTo(
            fn($request) =>
            $request->expectsJson()
                ? response()->json(['message' => 'Unauthorized'], 401)
                : route('login')
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
