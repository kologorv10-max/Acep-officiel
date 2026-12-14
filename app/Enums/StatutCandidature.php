<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Traitement d'une candidature (écran Recrutement › Candidatures ; non visible du candidat). */
enum StatutCandidature: string implements HasColor, HasLabel
{
    case Recue = 'recue';
    case Preselectionnee = 'preselectionnee';
    case Entretien = 'entretien';
    case Retenue = 'retenue';
    case NonRetenue = 'non_retenue';

    public function getLabel(): string
    {
        return match ($this) {
            self::Recue => 'Reçue',
            self::Preselectionnee => 'Présélectionnée',
            self::Entretien => 'Entretien',
            self::Retenue => 'Retenue',
            self::NonRetenue => 'Non retenue',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Recue => 'warning',
            self::Preselectionnee => 'info',
            self::Entretien => 'primary',
            self::Retenue => 'success',
            self::NonRetenue => 'gray',
        };
    }
}
