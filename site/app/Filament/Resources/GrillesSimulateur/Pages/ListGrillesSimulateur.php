<?php

namespace App\Filament\Resources\GrillesSimulateur\Pages;

use App\Filament\Resources\GrillesSimulateur\GrilleSimulateurResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGrillesSimulateur extends ListRecords
{
    protected static string $resource = GrilleSimulateurResource::class;

    public function getSubheading(): ?string
    {
        return 'Le site applique, pour chaque simulateur, la grille la plus récente dont la date d’effet est passée. Aucun taux de crédit n’étant publié par ACEP, la grille de crédit reste « indicative » tant qu’elle n’est pas déclarée officielle.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nouvelle grille')];
    }
}
