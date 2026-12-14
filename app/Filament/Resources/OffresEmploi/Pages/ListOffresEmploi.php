<?php

namespace App\Filament\Resources\OffresEmploi\Pages;

use App\Filament\Resources\OffresEmploi\OffreEmploiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListOffresEmploi extends ListRecords
{
    use Translatable;

    protected static string $resource = OffreEmploiResource::class;

    protected function getHeaderActions(): array
    {
        return [LocaleSwitcher::make(), CreateAction::make()];
    }
}
