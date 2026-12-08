<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Dokploy publica la app detrás de Traefik: confiar en X-Forwarded-*
        // para que las URLs y cookies salgan con https y el host correcto.
        $middleware->trustProxies(at: '*');

        // Sin sesión se va al login del panel (o del portal de clientes); con
        // sesión, el login lleva al panel (o al portal).
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('clientes', 'clientes/*') ? route('portal.login') : route('panel.login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('clientes', 'clientes/*') ? route('portal.dashboard') : route('panel.dashboard'));

        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
