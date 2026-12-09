<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Avancement d'un dossier déposé sur le site. Les quatre premiers statuts suivent l'ordre des étapes montrées au client
 * (libellés propres à chaque type : TypeDemande::etapes()) ; « Sans suite » arrête le dossier.
 */
enum StatutDemande: string implements HasColor, HasLabel
{
    case Recue = 'recue';
    case EnCours = 'en_cours';
    case Reponse = 'reponse';
    case Finalisee = 'finalisee';
    case SansSuite = 'sans_suite';

    public function getLabel(): string
    {
        return match ($this) {
            self::Recue => 'Reçue',
            self::EnCours => 'En cours',
            self::Reponse => 'Réponse / accord',
            self::Finalisee => 'Finalisée',
            self::SansSuite => 'Classée sans suite',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Recue => 'warning',
            self::EnCours => 'info',
            self::Reponse => 'primary',
            self::Finalisee => 'success',
            self::SansSuite => 'gray',
        };
    }

    /** Rang de l'étape (0 à 3) ; « Sans suite » : null. */
    public function rang(): ?int
    {
        return match ($this) {
            self::Recue => 0,
            self::EnCours => 1,
            self::Reponse => 2,
            self::Finalisee => 3,
            self::SansSuite => null,
        };
    }

    /** Libellé vu par le client et le personnel pour un type de dossier donné. */
    public function libellePour(TypeDemande $type): string
    {
        $rang = $this->rang();

        return $rang === null ? $this->getLabel() : $type->etapes()[$rang];
    }

    /** @return array<string, string> statuts proposés pour un type (libellés de ses étapes) */
    public static function optionsPour(TypeDemande $type): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->libellePour($type)])->all();
    }
}
