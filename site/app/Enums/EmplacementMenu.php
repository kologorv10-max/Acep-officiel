<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Emplacements des menus du site (Apparence › Menus, comme les « emplacements de thème » de WordPress) : la mise en
 * page de l'en-tête et du pied de page ne change pas, seul leur contenu se modifie.
 */
enum EmplacementMenu: string implements HasLabel
{
    case Principal = 'principal';
    case Pied1 = 'pied_1';
    case Pied2 = 'pied_2';
    case Pied3 = 'pied_3';
    case Pied4 = 'pied_4';

    public function getLabel(): string
    {
        return match ($this) {
            self::Principal => 'Menu principal',
            self::Pied1 => 'Pied de page : colonne 1',
            self::Pied2 => 'Pied de page : colonne 2',
            self::Pied3 => 'Pied de page : colonne 3',
            self::Pied4 => 'Pied de page : colonne 4',
        };
    }

    /** Où le menu s'affiche sur le site. */
    public function description(): string
    {
        return match ($this) {
            self::Principal => 'En-tête sur ordinateur et menu « burger » sur téléphone (le même menu pour les deux). Un élément qui a des liens de sous-menu s\'ouvre au survol sur ordinateur, au toucher sur téléphone.',
            self::Pied1 => 'Première colonne de liens du pied de page (après les coordonnées).',
            self::Pied2 => 'Deuxième colonne de liens du pied de page.',
            self::Pied3 => 'Troisième colonne de liens du pied de page.',
            self::Pied4 => 'Quatrième colonne de liens du pied de page.',
        };
    }

    /** Menu à deux niveaux (éléments qui ouvrent un sous-menu). */
    public function aDesSousMenus(): bool
    {
        return $this === self::Principal;
    }

    /** Colonne du pied de page : un titre au-dessus des liens. */
    public function aUnTitre(): bool
    {
        return $this !== self::Principal;
    }
}
