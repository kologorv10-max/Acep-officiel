<?php

namespace App\Filament\Resources\PagesSite\Pages;

use App\Filament\Resources\PagesSite\PageSiteResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

/** Réglages d'une page (titre, adresse, description, diffusion). Le contenu se modifie dans l'éditeur. */
class EditPageSite extends EditRecord
{
    protected static string $resource = PageSiteResource::class;

    public function getTitle(): string
    {
        return 'Réglages : '.$this->getRecord()->titre;
    }

    /** Champs traduits (titre, description) : la valeur française, pas le tableau des langues. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach ($this->getRecord()->getTranslatableAttributes() as $champ) {
            if (array_key_exists($champ, $data)) {
                $data[$champ] = $this->getRecord()->getTranslation($champ, 'fr', false);
            }
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('editeur')->label('Modifier avec l’éditeur')->icon(Heroicon::OutlinedPaintBrush)
                ->url(fn () => PageSiteResource::getUrl('editeur', ['record' => $this->getRecord()])),
            Action::make('voir')->label('Voir')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(fn () => $this->getRecord()->url(), shouldOpenInNewTab: true)
                ->visible(fn () => $this->getRecord()->estEnLigne()),
            DeleteAction::make()->label('Mettre à la corbeille')->successNotificationTitle('Page mise à la corbeille'),
        ];
    }
}
