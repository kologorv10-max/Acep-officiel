<?php

namespace App\Filament\Resources\OffresEmploi\Pages;

use App\Filament\Resources\OffresEmploi\OffreEmploiResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateOffreEmploi extends CreateRecord
{
    use Translatable;

    protected static string $resource = OffreEmploiResource::class;

    public function getTitle(): string
    {
        return 'Nouvelle offre d’emploi';
    }

    protected function getHeaderActions(): array
    {
        return [LocaleSwitcher::make()];
    }
}
