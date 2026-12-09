<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\Resources\Articles\ArticleResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

/** Réglages d'une actualité (titre, chapô, photo, catégorie, date) ; le texte s'écrit dans l'éditeur visuel. */
class EditArticle extends EditRecord
{
    use Translatable;

    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            Action::make('editeur')->label('Modifier le texte avec l’éditeur')->icon(Heroicon::OutlinedPaintBrush)
                ->url(fn () => ArticleResource::getUrl('editeur', ['record' => $this->getRecord()])),
            Action::make('voir')->label('Voir l’actualité')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(fn () => $this->getRecord()->url(), shouldOpenInNewTab: true)
                ->visible(fn () => $this->getRecord()->estVisible()),
            DeleteAction::make()->label('Mettre à la corbeille')->modalHeading('Mettre l’actualité à la corbeille')
                ->modalDescription('L’adresse répondra « page introuvable ». Récupérable 30 jours dans la corbeille.'),
        ];
    }
}
