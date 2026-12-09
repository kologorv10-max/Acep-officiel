<?php

namespace App\Filament\Resources\SectionsModeles\Pages;

use App\Filament\Resources\SectionsModeles\SectionModeleResource;
use Filament\Resources\Pages\ListRecords;

/** Pas de bouton de création : une section modèle s'enregistre depuis l'éditeur d'une page. */
class ListSectionsModeles extends ListRecords
{
    protected static string $resource = SectionModeleResource::class;

    public function getSubheading(): ?string
    {
        return 'Pour en créer une : dans l’éditeur d’une page, sélectionnez une section, puis cliquez sur l’icône signet de sa barre d’outils.';
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
