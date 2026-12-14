<?php

namespace App\Filament\Resources\Partenaires\Pages;

use App\Filament\Resources\Partenaires\PartenaireResource;
use App\Models\Partenaire;
use Filament\Resources\Pages\CreateRecord;

class CreatePartenaire extends CreateRecord
{
    protected static string $resource = PartenaireResource::class;

    /** Nouveau partenaire : en fin de liste. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['ordre'] = (int) Partenaire::max('ordre') + 1;

        return PartenaireResource::logoDepose($data);
    }
}
