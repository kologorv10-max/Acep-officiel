<?php

namespace App\Filament\Resources\GrillesSimulateur\Pages;

use App\Filament\Resources\GrillesSimulateur\GrilleSimulateurResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGrilleSimulateur extends CreateRecord
{
    protected static string $resource = GrilleSimulateurResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
