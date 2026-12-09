<?php

namespace App\Providers;

use App\Policies\RolePolicy;
use App\Support\DonneesSite;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Données communes du site public : lues une fois par requête
        $this->app->scoped(DonneesSite::class);
        // Réglages › Textes du site : textes modifiés au back office, appliqués par-dessus le code (et lang/*.json)
        $this->app->extend('translation.loader', fn ($chargeur) => new \App\Support\ChargeurTextes($chargeur));
    }

    public function boot(): void
    {
        // Écran « Rôles » de Shield : policy hors découverte automatique (sinon ouvert à tout compte du back office).
        Gate::policy(Role::class, RolePolicy::class);

        // Vues du site public : $parametres (Réglages › Paramètres du site) et $site (agences, réseau, données des scripts)
        View::composer(['layouts.site', 'pages.*', 'partials.*', 'produits.*', 'errors.*'], function ($vue) {
            $site = DonneesSite::courantes();
            $vue->with(['site' => $site, 'parametres' => $site->parametres]);
        });

        // Pages du code reprenables dans l'éditeur (App\Support\PagesRemplacables) : @bloc('type', [options]) rend un bloc
        // de données (son repère pendant la reprise), @jeton('nom') une valeur des Paramètres (son jeton pendant la reprise)
        Blade::directive('bloc', fn (string $arguments) => "<?php echo \\App\\Support\\BlocsDynamiques::directive({$arguments}); ?>");
        Blade::directive('jeton', fn (string $arguments) => "<?php echo \\App\\Support\\Jetons::directive({$arguments}); ?>");
    }
}
