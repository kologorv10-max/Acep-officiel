<?php

namespace App\Filament\Resources\Utilisateurs\Pages;

use App\Filament\Resources\Utilisateurs\UtilisateurResource;
use App\Support\Comptes;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateUtilisateur extends CreateRecord
{
    protected static string $resource = UtilisateurResource::class;

    protected static ?string $title = 'Nouvel utilisateur';

    /** Mot de passe aléatoire jamais communiqué : la personne choisit le sien par le lien d'invitation. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['password'] = Str::password(40);

        return $data;
    }

    protected function afterCreate(): void
    {
        Comptes::journaliserRoles($this->record, []);
        Comptes::inviter($this->record);

        Notification::make()->success()
            ->title('Invitation envoyée à '.$this->record->email)
            ->body('La personne y trouvera le lien pour choisir son mot de passe.')
            ->send();
    }

    protected function getCreatedNotification(): ?Notification
    {
        return null;
    }
}
