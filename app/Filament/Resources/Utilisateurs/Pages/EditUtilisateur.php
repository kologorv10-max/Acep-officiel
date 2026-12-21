<?php

namespace App\Filament\Resources\Utilisateurs\Pages;

use App\Filament\Resources\Utilisateurs\UtilisateurResource;
use App\Notifications\AdresseCompteModifiee;
use App\Support\Comptes;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Notification;

class EditUtilisateur extends EditRecord
{
    protected static string $resource = UtilisateurResource::class;

    /** Rôles avant l'enregistrement, pour le journal. */
    protected array $rolesAvant = [];

    protected ?string $adresseAvant = null;

    protected function getHeaderActions(): array
    {
        return [
            UtilisateurResource::actionInviter(),
            UtilisateurResource::actionReinitialiserDoubleAuth(),
            UtilisateurResource::actionSupprimer(),
        ];
    }

    protected function beforeSave(): void
    {
        $this->rolesAvant = $this->record->roles()->pluck('name')->all();
        $this->adresseAvant = $this->record->getOriginal('email');
    }

    protected function afterSave(): void
    {
        Comptes::journaliserRoles($this->record, $this->rolesAvant);

        // Changement d'adresse : l'ancienne est prévenue
        if ($this->adresseAvant && $this->adresseAvant !== $this->record->email) {
            rescue(fn () => Notification::route('mail', $this->adresseAvant)->notify(new AdresseCompteModifiee($this->record->name)));
        }
    }
}
