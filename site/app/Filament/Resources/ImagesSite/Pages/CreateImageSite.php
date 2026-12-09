<?php

namespace App\Filament\Resources\ImagesSite\Pages;

use App\Filament\Resources\ImagesSite\ImageSiteResource;
use Filament\Resources\Pages\CreateRecord;

class CreateImageSite extends CreateRecord
{
    protected static string $resource = ImageSiteResource::class;

    public function getTitle(): string
    {
        return 'Ajouter une image';
    }

    protected function getRedirectUrl(): string
    {
        return ImageSiteResource::getUrl();
    }
}
