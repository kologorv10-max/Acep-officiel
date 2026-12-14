<?php

namespace App\Filament\Resources\Utilisateurs\Pages;

use App\Filament\Resources\Utilisateurs\UtilisateurResource;
use App\Support\Comptes;
use Filament\Resources\Pages\EditRecord;

class EditUtilisateur extends EditRecord
{
    protected static string $resource = UtilisateurResource::class;

    /** Rôles avant l'enregistrement, pour le journal. */
    protected array $rolesAvant = [];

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
    }

    protected function afterSave(): void
    {
        Comptes::journaliserRoles($this->record, $this->rolesAvant);
    }
}
