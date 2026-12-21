<?php

namespace App\Providers;

use App\Filament\Pages\SauvegardesSite;
use App\Filament\Pages\Supervision;
use App\Models\Candidature;
use App\Models\Demande;
use App\Models\User;
use App\Policies\ActivityPolicy;
use App\Policies\RolePolicy;
use App\Supervision\CertificatCheck;
use App\Supervision\ConfigurationProductionCheck;
use App\Supervision\SauvegardesCheck;
use App\Supervision\StockageCheck;
use App\Support\Alertes;
use App\Support\ChargeurTextes;
use App\Support\DonneesSite;
use App\Support\GrillesEnVigueur;
use App\Support\Langues;
use App\Support\Recherche;
use App\Support\Telephone;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Health\Checks\Checks\CacheCheck;
use Spatie\Health\Checks\Checks\DatabaseCheck;
use Spatie\Health\Checks\Checks\OptimizedAppCheck;
use Spatie\Health\Checks\Checks\PingCheck;
use Spatie\Health\Checks\Checks\ScheduleCheck;
use Spatie\Health\Checks\Checks\UsedDiskSpaceCheck;
use Spatie\Health\Enums\Status;
use Spatie\Health\Facades\Health;
use Spatie\Health\Notifications\CheckFailedNotification;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Données communes du site public : lues une fois par requête
        $this->app->scoped(DonneesSite::class);
        // Grilles des simulateurs en vigueur (étape 6a) : lues une fois par requête
        $this->app->scoped(GrillesEnVigueur::class);
        // Apparence › Textes du site : textes modifiés au back office, appliqués par-dessus le code (et lang/*.json)
        $this->app->extend('translation.loader', fn ($chargeur) => new ChargeurTextes($chargeur));
    }

    public function boot(): void
    {
        // Recherches des listes du back office sans distinction de majuscules ni d'accents
        Recherche::brancher();
        // Écran « Rôles » de Shield : policy hors découverte automatique (sinon ouvert à tout compte du back office).
        Gate::policy(Role::class, RolePolicy::class);
        // Journal des opérations : modèle de spatie/activitylog, policy enregistrée à la main
        Gate::policy(Activity::class, ActivityPolicy::class);

        // Administration › Utilisateurs : date de dernière connexion (sans journal ni changement de updated_at)
        Event::listen(Login::class, function (Login $evenement) {
            if ($evenement->user instanceof User) {
                $evenement->user->forceFill(['derniere_connexion_le' => now()])->saveQuietly(['timestamps' => false]);
            }
        });

        // Site bilingue (étape 6c) : en anglais, url('/x') et route('x') donnent /en/x (App\Support\Langues)
        URL::formatPathUsing(fn (string $chemin) => Langues::formaterChemin($chemin));

        // Vues du site public : $parametres (Réglages › Paramètres du site) et $site (agences, réseau, données des scripts)
        View::composer(['layouts.site', 'pages.*', 'partials.*', 'produits.*', 'errors.*'], function ($vue) {
            $site = DonneesSite::courantes();
            $vue->with(['site' => $site, 'parametres' => $site->parametres]);
        });

        // Pages du code reprenables dans l'éditeur (App\Support\PagesRemplacables) : @bloc('type', [options]) rend un bloc
        // de données (son repère pendant la reprise), @jeton('nom') une valeur des Paramètres (son jeton pendant la reprise)
        Blade::directive('bloc', fn (string $arguments) => "<?php echo \\App\\Support\\BlocsDynamiques::directive({$arguments}); ?>");
        Blade::directive('jeton', fn (string $arguments) => "<?php echo \\App\\Support\\Jetons::directive({$arguments}); ?>");

        // Serveur derrière un proxy ou un pare-feu applicatif (TRUSTED_PROXIES) : vraie adresse du visiteur pour les limites
        if (filled(config('site.proxies'))) {
            TrustProxies::at(config('site.proxies'));
        }

        // Formulaires du site : 5 dépôts par minute pour un même téléphone, 30 pour une même adresse IP (les opérateurs mobiles
        // font partager une adresse à de nombreux clients : 5 par adresse les bloquait entre eux) ; de même pour le suivi
        RateLimiter::for('formulaires', fn (Request $requete) => collect([
            Limit::perMinute(30)->by($requete->ip().'|'.$requete->path()),
            ($tel = Telephone::normaliser(is_string($requete->input('telephone')) ? $requete->input('telephone') : '')) ? Limit::perMinute(5)->by($tel.'|'.$requete->path()) : null,
        ])->filter()->map(fn (Limit $limite) => $limite->response(fn () => $this->tropDEnvois($requete)))->values()->all());
        RateLimiter::for('assistant', fn (Request $requete) => Limit::perMinute(60)->by($requete->ip())
            ->response(fn () => $this->tropDEnvois($requete)));
        RateLimiter::for('suivi', fn (Request $requete) => [
            Limit::perMinute(30)->by($requete->ip())->response(fn () => $this->tropDEnvois($requete)),
            Limit::perMinute(10)->by('suivi|'.mb_strtoupper(is_string($requete->input('numero')) ? trim($requete->input('numero')) : ''))->response(fn () => $this->tropDEnvois($requete)),
        ]);

        // Surveillance du site (EX 4.13.1, spatie/laravel-health, repris d'Acep-Burkina) : contrôles toutes les 5 minutes
        // (routes/console.php), résultats dans Administration › Surveillance, alerte par e-mail à l'équipe technique et
        // dans la cloche en cas d'échec, état public sans détail sur /sante (sonde externe)
        $production = $this->app->isProduction();
        Health::checks([
            DatabaseCheck::new()->label('Base de données'),
            CacheCheck::new()->label('Cache'),
            StockageCheck::new(),
            UsedDiskSpaceCheck::new()->label('Espace disque')->warnWhenUsedSpaceIsAbovePercentage(80)->failWhenUsedSpaceIsAbovePercentage(90),
            ScheduleCheck::new()->label('Tâches planifiées (cron)')->heartbeatMaxAgeInMinutes(3),
            SauvegardesCheck::new(),
            PingCheck::new()->label('Page d’accueil')->url((string) config('app.url'))->timeout(10)->failureMessage('La page d’accueil ne répond pas.')->if($production),
            CertificatCheck::new()->if($production),
            ConfigurationProductionCheck::new()->if($production),
            OptimizedAppCheck::new()->label('Application optimisée (caches)')->if($production),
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

        Demande::created($quand(fn ($d) => Alertes::nouvelleDemande($d)));
        Candidature::created($quand(fn ($c) => Alertes::nouvelleCandidature($c)));
        foreach ([Demande::class, Candidature::class] as $classe) {
            $classe::updated($quand(function ($dossier): void {
                if ($dossier->wasChanged('responsable_id')) {
                    Alertes::attribution($dossier);
                }
            }));
        }

        // Incidents : sauvegarde de nuit en échec (l'e-mail part aussi à l'équipe technique)
        Event::listen(BackupHasFailed::class, function ($e): void {
            Alertes::incident('Échec de la sauvegarde', Str::limit($e->exception->getMessage(), 160), SauvegardesSite::getUrl(panel: 'admin'));
        });

        // Incidents de la surveillance : en même temps que l'e-mail à l'équipe technique (une alerte par heure au plus)
        Event::listen(NotificationSent::class, function ($evenement): void {
            if ($evenement->notification instanceof CheckFailedNotification && $evenement->channel === 'mail') {
                $echecs = collect($evenement->notification->results)
                    ->reject(fn ($r) => $r->status === Status::ok() || $r->status === Status::skipped())
                    ->map(fn ($r) => $r->check->getLabel())->join(', ');
                Alertes::incident('Incident détecté par la surveillance du site', $echecs ?: null, Supervision::getUrl(panel: 'admin'));
            }
        });
    }

    private function tropDEnvois(Request $requete): Response
    {
        $message = __('Trop d’envois en peu de temps : merci de réessayer dans une minute.');

        return $requete->expectsJson()
            ? response()->json(['message' => $message], 429)
            : back()->withErrors(['formulaire' => $message])->withInput(Arr::except($requete->input(), ['_token']));
    }
}
