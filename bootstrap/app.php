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
        // Adresses réservées aux comptes (aperçus, enregistrement de l'éditeur…) : connexion du back office (il n'y a
        // pas de route « login » ; sans cela, une personne non connectée obtenait une erreur 500)
        $middleware->redirectGuestsTo(fn () => route('filament.admin.auth.login'));
        // Langue du site public (routes/web.php : « langue:fr », « langue:en »)
        $middleware->alias(['langue' => App\Http\Middleware\DefinirLangue::class, 'compter' => App\Http\Middleware\CompterVisite::class, 'back-office' => App\Http\Middleware\AccesBackOffice::class]);
        // Anciennes adresses (acep-bf.com, pages renommées) : 301 vers la nouvelle page, avant le routage (Réglages › Redirections)
        $middleware->prepend(App\Http\Middleware\AppliquerRedirections::class);
        // En-têtes de sécurité et CSP à nonce du site public (pas sur /admin : Filament a besoin d'unsafe-eval)
        $middleware->append(App\Http\Middleware\EnTetesSecurite::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Adresse inconnue sous /en (aucune route, donc pas de middleware « langue ») : page d'erreur en anglais
        $exceptions->render(function (Symfony\Component\HttpKernel\Exception\HttpException $e, Request $request) {
            if ($request->is('en', 'en/*')) {
                App\Support\Langues::activer('en');
            }

            return null;
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
