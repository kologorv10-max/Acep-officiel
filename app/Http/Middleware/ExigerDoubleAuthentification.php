<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Auth\MultiFactor\Http\Middleware\EnsureMultiFactorAuthenticationIsEnabled;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

/**
 * Double authentification obligatoire selon le rôle (DOUBLE_AUTH_ROLES, config/site.php). Filament n'évalue
 * « obligatoire » qu'à l'enregistrement des routes, sans utilisateur : le panneau la déclare donc obligatoire et ce
 * middleware laisse passer les comptes dont aucun rôle ne l'exige. Les autres sont envoyés vers sa configuration.
 */
class ExigerDoubleAuthentification extends EnsureMultiFactorAuthenticationIsEnabled
{
    public function handle(Request $request, Closure $next): mixed
    {
        $utilisateur = Filament::auth()->user();
        if (! $utilisateur || ! $utilisateur->doitAvoirLaDoubleAuthentification()) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }
}
