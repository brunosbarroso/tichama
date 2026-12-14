<?php

use App\Http\Middleware\DefinirModuloAtivo;
use App\Http\Middleware\EnsureAcessoItem;
use App\Http\Middleware\EnsureModuloAccess;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            DefinirModuloAtivo::class,
            HandleInertiaRequests::class,
        ]);

        $middleware->alias([
            'acesso' => EnsureAcessoItem::class,
            'modulo' => EnsureModuloAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
