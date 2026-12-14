<?php

namespace App\Filament\Resources\Agences\Pages;

use App\Filament\Resources\Agences\AgenceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditAgence extends EditRecord
{
    use Translatable;

    protected static string $resource = AgenceResource::class;

    protected function getHeaderActions(): array
    {
        return [LocaleSwitcher::make(), DeleteAction::make()];
    }
}
