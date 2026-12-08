<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Env;

// Le .env n'est pas recopié dans l'environnement du processus (putenv) : sous Apache multithread (WAMP, PHP « thread-safe »),
// cet environnement est partagé entre les requêtes simultanées et PHP le vide à la fin de chacune ; une requête parallèle se
// retrouvait alors sans configuration (APP_ENV=production, pas de clé, base SQLite). Constaté et corrigé sur le projet
// Acep-Burkina le 22/10/2026 : ne pas retirer cette ligne.
Env::disablePutenv();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
