<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adresses du back office servies hors du panneau Filament (routes/web.php : fichiers privés, aperçus, enregistrements
 * de l'éditeur) : mêmes conditions d'accès que le panneau, contrôlées à chaque requête. Sans ce contrôle, un compte
 * désactivé dont la session restait ouverte téléchargeait encore les CV (audit du 19/12/2026). Réponses jamais gardées
 * par le navigateur ni par un serveur intermédiaire.
 */
class AccesBackOffice
{
    public function handle(Request $request, Closure $next): Response
    {
        $compte = $request->user();
        abort_unless($compte?->canAccessPanel(Filament::getPanel('admin')), 403, 'Votre compte ne donne pas accès à cette page.');
        abort_if(
            $compte->doitAvoirLaDoubleAuthentification() && ! $compte->aLaDoubleAuthentification(),
            403,
            'Activez d’abord la double authentification de votre compte.',
        );

        $reponse = $next($request);
        $reponse->headers->set('Cache-Control', 'private, no-store, max-age=0');

        return $reponse;
    }
}
