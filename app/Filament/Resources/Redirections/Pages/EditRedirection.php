<?php

namespace App\Filament\Resources\Redirections\Pages;

use App\Filament\Resources\Redirections\RedirectionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRedirection extends EditRecord
{
    protected static string $resource = RedirectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
