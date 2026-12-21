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

    /** Taux mensuel (%) : Crédit TPE et TPE Plus, ou Crédit PME ($pme) s'il a son propre taux. */
    public function tauxCredit(bool $pme = false): float
    {
        $p = $this->grille(TypeGrille::Credit)['parametres'];

        return (float) ($pme && filled($p['taux_mensuel_pme'] ?? null) ? $p['taux_mensuel_pme'] : $p['taux_mensuel']);
    }

    /** Frais de gestion (% du montant, hors taxes) pour une durée en mois ; null si la grille n'en prévoit pas. */
    public function fraisGestion(int $mois, bool $pme = false): ?float
    {
        $p = $this->grille(TypeGrille::Credit)['parametres'];
        if ($pme && filled($p['frais_gestion_pme'] ?? null)) {
            return (float) $p['frais_gestion_pme'];
        }
        foreach (self::paliersFrais($p) as $palier) {
            if ($palier['jusqua_mois'] === null || $mois <= $palier['jusqua_mois']) {
                return (float) $palier['taux'];
            }
        }

        return null;
    }

    /** @return list<array{jusqua_mois: ?int, taux: float}> paliers triés, « au-delà » (null) en dernier */
    private static function paliersFrais(array $p): array
    {
        return collect($p['frais_gestion'] ?? [])->filter(fn ($x) => is_numeric($x['taux'] ?? null))
            ->map(fn ($x) => ['jusqua_mois' => filled($x['jusqua_mois'] ?? null) ? (int) $x['jusqua_mois'] : null, 'taux' => (float) $x['taux']])
            ->sortBy(fn ($x) => $x['jusqua_mois'] ?? PHP_INT_MAX)->values()->all();
    }

    /** Données du simulateur de crédit pour site.js (D.credit). */
    public function pourScript(): array
    {
        $p = $this->grille(TypeGrille::Credit)['parametres'];

        return [
            'taux' => $this->tauxCredit(),
            'tauxPme' => $this->tauxCredit(true),
            'frais' => self::paliersFrais($p),
            'fraisPme' => filled($p['frais_gestion_pme'] ?? null) ? (float) $p['frais_gestion_pme'] : null,
        ];
    }

    public function creditOfficiel(): bool
    {
        return $this->grille(TypeGrille::Credit)['officielle'];
    }

    /** « 2 » ou « 1,75 » */
    public static function pourcentage(float $taux, int $decimales = 2): string
    {
        // Anglais : 1.7867 ; français : 1,7867
        $virgule = Langues::estAnglais() ? '.' : ',';

        return rtrim(rtrim(number_format($taux, $decimales, $virgule, Langues::estAnglais() ? ',' : ' '), '0'), $virgule);
    }

    /** Mention du taux de crédit : « taux indicatif de 2 % par mois » (exemple) ou « taux de 2 % par mois » (officiel). */
    public function mentionCredit(): string
    {
        return $this->creditOfficiel()
            ? ($this->tauxCredit(true) !== $this->tauxCredit()
                ? __('taux de :taux % par mois hors taxes (Crédit TPE et TPE Plus ; :pme % pour le Crédit PME)', ['taux' => self::pourcentage($this->tauxCredit(), 4), 'pme' => self::pourcentage($this->tauxCredit(true), 4)])
                : __('taux de :taux % par mois hors taxes', ['taux' => self::pourcentage($this->tauxCredit(), 4)]))
            : __('taux indicatif de :taux % par mois', ['taux' => self::pourcentage($this->tauxCredit())]);
    }

    /** @return list<array{cle: string, nom: string, taux: float, jusqua: bool, mode: string, duree_fixe: ?int, duree_min?: ?int, duree_max?: ?int}> */
    public function formulesEpargne(): array
    {
        return array_values($this->grille(TypeGrille::Epargne)['parametres']['formules'] ?? []);
    }

    /** Libellé d'une formule dans la liste du simulateur : « Dépôt à terme (DAT) · jusqu’à 8,0 % » */
    public static function libelleFormule(array $formule): string
    {
        return __($formule['nom']).' · '.(! empty($formule['jusqua']) ? __('jusqu’à').' ' : '')
            .(Langues::estAnglais() ? number_format((float) $formule['taux'], 1).'%' : number_format((float) $formule['taux'], 1, ',', ' ').' %');
    }

    /** La durée respecte-t-elle les conditions de la formule ? */
    public static function dureeAdmise(array $formule, int $mois): bool
    {
        return $mois >= (int) ($formule['duree_min'] ?? 1) && $mois <= (int) (($formule['duree_max'] ?? null) ?: SimulationRappel::DUREE_MAX);
    }
}
