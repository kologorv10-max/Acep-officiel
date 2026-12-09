<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\Resources\Articles\ArticleResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

/** Nouvelle actualité : titre, adresse, catégorie, photo, date ; puis l'éditeur s'ouvre pour écrire le texte (brouillon). */
class CreateArticle extends CreateRecord
{
    use Translatable;

    protected static string $resource = ArticleResource::class;

    public function getTitle(): string
    {
        return 'Nouvelle actualité';
    }

    protected function getHeaderActions(): array
    {
        return [LocaleSwitcher::make()];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'user_id' => auth()->id(), 'publie' => false];
    }

    protected function getRedirectUrl(): string
    {
        return ArticleResource::getUrl('editeur', ['record' => $this->getRecord()]);
    }
}
