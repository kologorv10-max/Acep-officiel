<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\Bienvenue;
use App\Filament\Widgets\DernieresDemandes;
use App\Filament\Widgets\Indicateurs;
use Filament\Pages\Dashboard;

/**
 * Tableau de bord du back office (10/12/2026) : volontairement sobre — accueil et raccourcis, quatre chiffres clés,
 * dernières demandes. Chaque bloc ne s'affiche qu'aux rôles qui ont accès aux écrans concernés.
 */
class TableauDeBord extends Dashboard
{
    protected static ?string $title = 'Tableau de bord';

    public function getWidgets(): array
    {
        return [Bienvenue::class, Indicateurs::class, DernieresDemandes::class];
    }

    public function getColumns(): int|array
    {
        return 1;
    }
}
