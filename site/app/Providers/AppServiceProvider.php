<?php

namespace App\Providers;

use App\Policies\RolePolicy;
use App\Support\DonneesSite;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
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
        // Grilles des simulateurs en vigueur (étape 6a) : lues une fois par requête
        $this->app->scoped(\App\Support\GrillesEnVigueur::class);
        // Réglages › Textes du site : textes modifiés au back office, appliqués par-dessus le code (et lang/*.json)
        $this->app->extend('translation.loader', fn ($chargeur) => new \App\Support\ChargeurTextes($chargeur));
    }

    public function boot(): void
    {
        // Écran « Rôles » de Shield : policy hors découverte automatique (sinon ouvert à tout compte du back office).
        Gate::policy(Role::class, RolePolicy::class);
        // Journal des opérations : modèle de spatie/activitylog, policy enregistrée à la main
        Gate::policy(\Spatie\Activitylog\Models\Activity::class, \App\Policies\ActivityPolicy::class);

        // Réglages › Utilisateurs : date de dernière connexion (sans journal ni changement de updated_at)
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function (\Illuminate\Auth\Events\Login $evenement) {
            if ($evenement->user instanceof \App\Models\User) {
                $evenement->user->forceFill(['derniere_connexion_le' => now()])->saveQuietly(['timestamps' => false]);
            }
        });

        // Site bilingue (étape 6c) : en anglais, url('/x') et route('x') donnent /en/x (App\Support\Langues)
        \Illuminate\Support\Facades\URL::formatPathUsing(fn (string $chemin) => \App\Support\Langues::formaterChemin($chemin));

        // Vues du site public : $parametres (Réglages › Paramètres du site) et $site (agences, réseau, données des scripts)
        View::composer(['layouts.site', 'pages.*', 'partials.*', 'produits.*', 'errors.*'], function ($vue) {
            $site = DonneesSite::courantes();
            $vue->with(['site' => $site, 'parametres' => $site->parametres]);
        });

        // Pages du code reprenables dans l'éditeur (App\Support\PagesRemplacables) : @bloc('type', [options]) rend un bloc
        // de données (son repère pendant la reprise), @jeton('nom') une valeur des Paramètres (son jeton pendant la reprise)
        Blade::directive('bloc', fn (string $arguments) => "<?php echo \\App\\Support\\BlocsDynamiques::directive({$arguments}); ?>");
        Blade::directive('jeton', fn (string $arguments) => "<?php echo \\App\\Support\\Jetons::directive({$arguments}); ?>");

        // Formulaires du site (étape 5) : 5 dépôts par minute, par adresse IP et par formulaire ; 10 recherches de suivi
        RateLimiter::for('formulaires', fn (Request $requete) => Limit::perMinute(5)->by($requete->ip().'|'.$requete->path())
            ->response(fn () => $this->tropDEnvois($requete)));
        RateLimiter::for('suivi', fn (Request $requete) => Limit::perMinute(10)->by($requete->ip())
            ->response(fn () => $this->tropDEnvois($requete)));
    }

    private function tropDEnvois(Request $requete): \Symfony\Component\HttpFoundation\Response
    {
        $message = __('Trop d’envois en peu de temps : merci de réessayer dans une minute.');

        return $requete->expectsJson()
            ? response()->json(['message' => $message], 429)
            : back()->withErrors(['formulaire' => $message])->withInput(\Illuminate\Support\Arr::except($requete->input(), ['_token']));
    }
}
