<?php

use App\Http\Middleware\AccesBackOffice;
use App\Http\Middleware\AdapterImages;
use App\Http\Middleware\AppliquerRedirections;
use App\Http\Middleware\CompterVisite;
use App\Http\Middleware\DefinirLangue;
use App\Http\Middleware\EnTetesSecurite;
use App\Http\Middleware\RestituerSaisie;
use App\Support\Langues;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Env;
use Symfony\Component\HttpKernel\Exception\HttpException;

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
        $middleware->alias(['langue' => DefinirLangue::class, 'images' => AdapterImages::class, 'saisie' => RestituerSaisie::class, 'compter' => CompterVisite::class, 'back-office' => AccesBackOffice::class]);
        // Anciennes adresses (acep-bf.com, pages renommées) : 301 vers la nouvelle page, avant le routage (Réglages › Redirections)
        $middleware->prepend(AppliquerRedirections::class);
        // En-têtes de sécurité et CSP à nonce du site public (pas sur /admin : Filament a besoin d'unsafe-eval)
        $middleware->append(EnTetesSecurite::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Adresse inconnue sous /en (aucune route, donc pas de middleware « langue ») : page d'erreur en anglais
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($request->is('en', 'en/*')) {
                Langues::activer('en');
            }
            // Session expirée pendant la saisie d'un formulaire du site, sans JavaScript : retour au formulaire, saisie rendue
            // (avec JavaScript, site.js demande un nouveau jeton et renvoie de lui-même)
            if ($e->getStatusCode() === 419 && $request->is('formulaires/*', 'en/formulaires/*') && ! $request->expectsJson()) {
                $id = (string) $request->input('_formulaire');

                return redirect()->to(strtok(url()->previous(), '#').(preg_match('/^[a-z][a-z-]{0,30}$/', $id) ? '#'.$id : ''))
                    ->withInput($request->except(['_token', 'cf-turnstile-response']))
                    ->withErrors(['formulaire' => __('La page était restée ouverte trop longtemps : vérifiez votre saisie puis renvoyez le formulaire.')]);
            }

            return null;
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
