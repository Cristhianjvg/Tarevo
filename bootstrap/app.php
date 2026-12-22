<?php

use App\Modules\Configuracion\Console\Commands\CrearSupervisor;
use App\Modules\Operaciones\Console\Commands\GenerarTareasDeRutinas;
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
    ->withCommands([
        CrearSupervisor::class,
        GenerarTareasDeRutinas::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo(fn () => route('dashboard'));

        // En producción Traefik (Dokploy) termina el HTTPS y reenvía la petición;
        // sin esto Laravel genera los enlaces con http:// y el navegador los bloquea.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
