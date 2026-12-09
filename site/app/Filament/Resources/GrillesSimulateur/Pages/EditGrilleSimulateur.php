<?php

namespace App\Filament\Resources\GrillesSimulateur\Pages;

use App\Filament\Resources\GrillesSimulateur\GrilleSimulateurResource;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

/** Une grille remplacée (historique) ne se modifie pas, même par le super administrateur : on crée une nouvelle version. */
class EditGrilleSimulateur extends EditRecord
{
    protected static string $resource = GrilleSimulateurResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if ($this->record->etat() === 'Remplacée') {
            Notification::make()->title('Cette grille a été remplacée : elle reste telle quelle dans l’historique. Créez une nouvelle version.')->warning()->send();
            $this->redirect(static::getResource()::getUrl('index'));
        }
    }

    public function getSubheading(): ?string
    {
        return 'État : '.$this->record->etat().'.';
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->visible(fn () => $this->record->date_effet->isFuture())];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
