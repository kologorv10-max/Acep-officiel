<?php

namespace App\Filament\Resources\Agences\Pages;

use App\Filament\Resources\Agences\AgenceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListAgences extends ListRecords
{
    use Translatable;

    protected static string $resource = AgenceResource::class;

    protected function getHeaderActions(): array
    {
        return [LocaleSwitcher::make(), CreateAction::make()];
    }
}
