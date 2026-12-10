<?php

namespace App\Support;

use App\Enums\TypeGrille;
use App\Models\GrilleSimulateur;

/**
 * Grilles appliquées par les simulateurs du site (étape 6a), lues une fois par requête : taux du crédit (% par mois),
 * formules d'épargne, et caractère officiel (sinon : « taux indicatif »). Sans grille en base : valeurs de
 * database/data/grilles.json (rendu identique).
 */
class GrillesEnVigueur
{
    private array $grilles = [];

    public static function courantes(): self
    {
        return app(self::class);
    }

    /** @return array{officielle: bool, parametres: array} */
    public function grille(TypeGrille $type): array
    {
        return $this->grilles[$type->value] ??= ($g = GrilleSimulateur::enVigueur($type))
            ? ['officielle' => $g->officielle, 'parametres' => $g->parametres]
            : GrilleSimulateur::depart($type);
    }

    public function tauxCredit(): float
    {
        return (float) $this->grille(TypeGrille::Credit)['parametres']['taux_mensuel'];
    }

    public function creditOfficiel(): bool
    {
        return $this->grille(TypeGrille::Credit)['officielle'];
    }

    /** « 2 » ou « 1,75 » */
    public static function pourcentage(float $taux, int $decimales = 2): string
    {
        return rtrim(rtrim(number_format($taux, $decimales, ',', ' '), '0'), ',');
    }

    /** Mention du taux de crédit : « taux indicatif de 2 % par mois » (exemple) ou « taux de 2 % par mois » (officiel). */
    public function mentionCredit(): string
    {
        return $this->creditOfficiel()
            ? __('taux de :taux % par mois', ['taux' => self::pourcentage($this->tauxCredit())])
            : __('taux indicatif de :taux % par mois', ['taux' => self::pourcentage($this->tauxCredit())]);
    }

    /** @return list<array{cle: string, nom: string, taux: float, jusqua: bool, mode: string, duree_fixe: ?int}> */
    public function formulesEpargne(): array
    {
        return array_values($this->grille(TypeGrille::Epargne)['parametres']['formules'] ?? []);
    }

    /** Libellé d'une formule dans la liste du simulateur : « Dépôt à terme (DAT) · jusqu’à 8,0 % » */
    public static function libelleFormule(array $formule): string
    {
        return __($formule['nom']).' · '.(! empty($formule['jusqua']) ? __('jusqu’à').' ' : '')
            .number_format((float) $formule['taux'], 1, ',', ' ').' %';
    }
}
