<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\ActiviteDemandes;
use App\Filament\Widgets\ASurveiller;
use App\Filament\Widgets\Bienvenue;
use App\Filament\Widgets\ChiffresCles;
use App\Filament\Widgets\DernieresDemandes;
use App\Filament\Widgets\MesDossiers;
use App\Filament\Widgets\SuiviDemandes;
use Filament\Pages\Dashboard;

/**
 * Tableau de bord du back office (refait le 13/12/2026) : bandeau d'accueil (résumé du jour, raccourcis), quatre
 * chiffres clés, demandes des 30 derniers jours et étapes du traitement, dernières demandes et « À surveiller ».
 * Chaque bloc ne s'affiche qu'aux rôles qui ont accès aux écrans concernés. Grille de 12 colonnes sur grand écran.
 */
class TableauDeBord extends Dashboard
{
    protected static ?string $title = 'Tableau de bord';

    /** Pas de titre Filament : le bandeau d'accueil (Widgets\Bienvenue) porte le h1, comme l'en-tête des pages du site. */
    public function getHeading(): string
    {
        return '';
    }

    public function getWidgets(): array
    {
        return [Bienvenue::class, ChiffresCles::class, MesDossiers::class, ActiviteDemandes::class, SuiviDemandes::class, DernieresDemandes::class, ASurveiller::class];
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'xl' => 12];
    }
}
