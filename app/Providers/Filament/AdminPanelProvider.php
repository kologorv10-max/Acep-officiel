<?php

namespace App\Providers\Filament;

use App\Filament\CouleursAcep;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use LaraZeus\SpatieTranslatable\SpatieTranslatablePlugin;

/** Back office ACEP Burkina (/admin), aux couleurs de la maquette officielle. */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->profile()
            // Double authentification : application d'authentification (Google Authenticator, Microsoft Authenticator…) avec
            // codes de secours, activée par chacun dans « Mon profil » ; obligatoire pour les rôles de DOUBLE_AUTH_ROLES
            ->multiFactorAuthentication(
                [\Filament\Auth\MultiFactor\App\AppAuthentication::make()->recoverable()],
                isRequired: true,
            )
            // « Obligatoire » ci-dessus : seulement pour les rôles de DOUBLE_AUTH_ROLES (vérifié à chaque requête)
            ->multiFactorAuthenticationRequiredMiddlewareName(\App\Http\Middleware\ExigerDoubleAuthentification::class)
            // Cloche des notifications (App\Support\Alertes) : nouveaux dossiers, attributions, incidents de sauvegarde
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s')
            // Quitter un formulaire modifié sans l'enregistrer : le navigateur demande confirmation
            ->unsavedChangesAlerts()
            ->navigationGroups(['Site web', 'Contenus', 'Apparence', 'Relation client', 'Recrutement', 'Réglages', 'Administration'])
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.styles-acep'))
            ->brandName('ACEP Burkina')
            ->brandLogo(asset('marque/logo-acep.png'))
            ->darkModeBrandLogo(asset('marque/logo-acep-blanc.png'))
            ->brandLogoHeight('2.4rem')
            ->colors([
                'primary' => CouleursAcep::vert(),
                'info' => CouleursAcep::menthe(),
            ])
            ->plugins([
                // Pas de FilamentShieldPlugin : son écran « Rôles » (droits modifiables à la main, écrasés par RoleSeeder)
                // est remplacé par Administration › Rôles et droits, en lecture seule. Les commandes shield:* restent utilisables.
                SpatieTranslatablePlugin::make()->defaultLocales(['fr', 'en']),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                \App\Filament\Pages\TableauDeBord::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
