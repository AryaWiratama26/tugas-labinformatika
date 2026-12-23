<?php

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
        $middleware->appendToGroup('web', \App\Http\Middleware\SetLocale::class);
        $middleware->appendToGroup('api', \App\Http\Middleware\SetApiLocale::class);
        // Key diperiksa sebelum data dicari, supaya tanpa key selalu 401, bukan 404
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\AuthenticateApiKey::class,
        );
        $middleware->alias(['api.key' => \App\Http\Middleware\AuthenticateApiKey::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Tanpa ini, klien yang tidak mengirim header Accept mendapat halaman HTML atau redirect
        $exceptions->shouldRenderJsonWhen(
            fn ($request, $e) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
