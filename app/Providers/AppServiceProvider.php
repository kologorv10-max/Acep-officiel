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
        // Apparence › Textes du site : textes modifiés au back office, appliqués par-dessus le code (et lang/*.json)
        $this->app->extend('translation.loader', fn ($chargeur) => new \App\Support\ChargeurTextes($chargeur));
    }

    public function boot(): void
    {
        // Recherches des listes du back office sans distinction de majuscules ni d'accents
        \App\Support\Recherche::brancher();
        // Écran « Rôles » de Shield : policy hors découverte automatique (sinon ouvert à tout compte du back office).
        Gate::policy(Role::class, RolePolicy::class);
        // Journal des opérations : modèle de spatie/activitylog, policy enregistrée à la main
        Gate::policy(\Spatie\Activitylog\Models\Activity::class, \App\Policies\ActivityPolicy::class);

        // Administration › Utilisateurs : date de dernière connexion (sans journal ni changement de updated_at)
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
        RateLimiter::for('assistant', fn (Request $requete) => Limit::perMinute(20)->by($requete->ip())
            ->response(fn () => $this->tropDEnvois($requete)));
        RateLimiter::for('suivi', fn (Request $requete) => Limit::perMinute(10)->by($requete->ip())
            ->response(fn () => $this->tropDEnvois($requete)));

        // Surveillance du site (EX 4.13.1, spatie/laravel-health, repris d'Acep-Burkina) : contrôles toutes les 5 minutes
        // (routes/console.php), résultats dans Administration › Surveillance, alerte par e-mail à l'équipe technique et
        // dans la cloche en cas d'échec, état public sans détail sur /sante (sonde externe)
        $production = $this->app->isProduction();
        \Spatie\Health\Facades\Health::checks([
            \Spatie\Health\Checks\Checks\DatabaseCheck::new()->label('Base de données'),
            \Spatie\Health\Checks\Checks\CacheCheck::new()->label('Cache'),
            \App\Supervision\StockageCheck::new(),
            \Spatie\Health\Checks\Checks\UsedDiskSpaceCheck::new()->label('Espace disque')->warnWhenUsedSpaceIsAbovePercentage(80)->failWhenUsedSpaceIsAbovePercentage(90),
            \Spatie\Health\Checks\Checks\ScheduleCheck::new()->label('Tâches planifiées (cron)')->heartbeatMaxAgeInMinutes(3),
            \App\Supervision\SauvegardesCheck::new(),
            \Spatie\Health\Checks\Checks\PingCheck::new()->label('Page d’accueil')->url((string) config('app.url'))->timeout(10)->failureMessage('La page d’accueil ne répond pas.')->if($production),
            \App\Supervision\CertificatCheck::new()->if($production),
            \App\Supervision\ConfigurationProductionCheck::new()->if($production),
            \Spatie\Health\Checks\Checks\OptimizedAppCheck::new()->label('Application optimisée (caches)')->if($production),
        ]);

        $this->brancherAlertes();
    }

    /** Notifications du back office (cloche) : App\Support\Alertes. */
    private function brancherAlertes(): void
    {
        // Attention : un écouteur d'événement de modèle qui renvoie false arrête les suivants (historique, journal).
        // D'où des fonctions qui ne renvoient rien, et non des expressions « condition && action ».
        // Pas d'alerte pour les dossiers créés en ligne de commande (données de démonstration), sauf en test.
        $alerter = fn () => ! $this->app->runningInConsole() || $this->app->runningUnitTests();
        $quand = fn (callable $action) => function ($modele) use ($alerter, $action): void {
            if ($alerter()) {
                $action($modele);
            }
        };

        \App\Models\Demande::created($quand(fn ($d) => \App\Support\Alertes::nouvelleDemande($d)));
        \App\Models\Candidature::created($quand(fn ($c) => \App\Support\Alertes::nouvelleCandidature($c)));
        foreach ([\App\Models\Demande::class, \App\Models\Candidature::class] as $classe) {
            $classe::updated($quand(function ($dossier): void {
                if ($dossier->wasChanged('responsable_id')) {
                    \App\Support\Alertes::attribution($dossier);
                }
            }));
        }

        // Incidents : sauvegarde de nuit en échec (l'e-mail part aussi à l'équipe technique)
        \Illuminate\Support\Facades\Event::listen(\Spatie\Backup\Events\BackupHasFailed::class, function ($e): void {
            \App\Support\Alertes::incident('Échec de la sauvegarde', \Illuminate\Support\Str::limit($e->exception->getMessage(), 160), \App\Filament\Pages\SauvegardesSite::getUrl(panel: 'admin'));
        });

        // Incidents de la surveillance : en même temps que l'e-mail à l'équipe technique (une alerte par heure au plus)
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Notifications\Events\NotificationSent::class, function ($evenement): void {
            if ($evenement->notification instanceof \Spatie\Health\Notifications\CheckFailedNotification && $evenement->channel === 'mail') {
                $echecs = collect($evenement->notification->results)
                    ->reject(fn ($r) => $r->status === \Spatie\Health\Enums\Status::ok() || $r->status === \Spatie\Health\Enums\Status::skipped())
                    ->map(fn ($r) => $r->check->getLabel())->join(', ');
                \App\Support\Alertes::incident('Incident détecté par la surveillance du site', $echecs ?: null, \App\Filament\Pages\Supervision::getUrl(panel: 'admin'));
            }
        });
    }

    private function tropDEnvois(Request $requete): \Symfony\Component\HttpFoundation\Response
    {
        $message = __('Trop d’envois en peu de temps : merci de réessayer dans une minute.');

        return $requete->expectsJson()
            ? response()->json(['message' => $message], 429)
            : back()->withErrors(['formulaire' => $message])->withInput(\Illuminate\Support\Arr::except($requete->input(), ['_token']));
    }
}
