<?php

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
        $middleware->alias([
            'acceso.modulo' => \App\Http\Middleware\VerificarAccesoModulo::class,
        ]);

        // SGC: conserva la ruta solicitada y avisa que se requiere iniciar sesión.
        $middleware->redirectGuestsTo(function (Request $request) {
            if (! $request->is('sgc', 'sgc/*')) {
                return route('login');
            }

            $request->session()->flash('warning', 'Debes iniciar sesión para acceder al módulo solicitado.');
            $destino = $request->isMethod('GET') && ! $request->is('sgc/dashboard')
                ? $request->getRequestUri()
                : '/sgc';

            return route('login', ['redirect' => $destino]);
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
