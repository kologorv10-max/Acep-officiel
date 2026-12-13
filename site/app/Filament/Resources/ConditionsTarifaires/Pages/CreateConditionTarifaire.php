<?php

namespace App\Filament\Resources\ConditionsTarifaires\Pages;

use App\Filament\Resources\ConditionsTarifaires\ConditionTarifaireResource;
use App\Models\ConditionTarifaire;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateConditionTarifaire extends CreateRecord
{
    use Translatable;

    protected static string $resource = ConditionTarifaireResource::class;

    protected function getHeaderActions(): array
    {
        return [LocaleSwitcher::make()];
    }

    /** Nouvelle ligne : à la fin de son tableau. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['ordre'] = (int) ConditionTarifaire::query()->max('ordre') + 1;

        return $data;
    }
}
