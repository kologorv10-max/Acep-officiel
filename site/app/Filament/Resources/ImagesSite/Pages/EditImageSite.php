<?php

namespace App\Filament\Resources\ImagesSite\Pages;

use App\Filament\Resources\ImagesSite\ImageSiteResource;
use App\Models\ImageSite;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditImageSite extends EditRecord
{
    protected static string $resource = ImageSiteResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->nomFichier();
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Supprimer')
                ->modalDescription(fn (ImageSite $record) => ImageSiteResource::avertissementSuppression($record)),
        ];
    }
}
