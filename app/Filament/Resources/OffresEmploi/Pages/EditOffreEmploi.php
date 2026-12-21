<?php

namespace App\Filament\Resources\OffresEmploi\Pages;

use App\Filament\Resources\OffresEmploi\OffreEmploiResource;
use App\Filament\SuppressionProtegee;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditOffreEmploi extends EditRecord
{
    use Translatable;

    protected static string $resource = OffreEmploiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            Action::make('voir')->label('Voir l’offre')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(fn () => $this->getRecord()->url(), shouldOpenInNewTab: true)
                ->visible(fn () => $this->getRecord()->publie && $this->getRecord()->aUnePage()),
            SuppressionProtegee::simple(),
        ];
    }
}
