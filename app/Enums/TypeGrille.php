<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Simulateur auquel s'applique une grille (Produits et services › Grilles des simulateurs). */
enum TypeGrille: string implements HasLabel
{
    case Credit = 'credit';
    case Epargne = 'epargne';

    public function getLabel(): string
    {
        return match ($this) {
            self::Credit => 'Simulateur de crédit',
            self::Epargne => 'Simulateur d’épargne',
        };
    }
}
