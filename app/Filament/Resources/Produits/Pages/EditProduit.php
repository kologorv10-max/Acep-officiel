<?php

namespace App\Filament\Resources\Produits\Pages;

use App\Filament\Resources\Produits\ProduitResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

/** Réglages d'une fiche (en-tête, photo, simulateur, menus, référencement) ; le corps s'écrit dans l'éditeur visuel. */
class EditProduit extends EditRecord
{
    use Translatable;

    protected static string $resource = ProduitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            Action::make('editeur')->label('Modifier la fiche avec l’éditeur')->icon(Heroicon::OutlinedPaintBrush)
                ->url(fn () => ProduitResource::getUrl('editeur', ['record' => $this->getRecord()])),
            Action::make('voir')->label('Voir la fiche')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(fn () => $this->getRecord()->url(), shouldOpenInNewTab: true)
                ->visible(fn () => $this->getRecord()->publie),
            DeleteAction::make()->label('Mettre à la corbeille')->modalHeading('Mettre la fiche à la corbeille')
                ->modalDescription('La fiche sort du site et des menus. Récupérable 30 jours dans la corbeille.'),
        ];
    }
}
