<?php

namespace App\Filament\Resources\PagesSite\Pages;

use App\Filament\Resources\PagesSite\PageSiteResource;
use Filament\Resources\Pages\CreateRecord;

/** Nouvelle page : titre et adresse, puis l'éditeur s'ouvre (comme WordPress). */
class CreatePageSite extends CreateRecord
{
    protected static string $resource = PageSiteResource::class;

    public function getTitle(): string
    {
        return 'Nouvelle page';
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Page créée';
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return PageSiteResource::getUrl('editeur', ['record' => $this->getRecord()]);
    }
}
