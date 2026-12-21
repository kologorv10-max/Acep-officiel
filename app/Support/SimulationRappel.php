<?php

namespace App\Support;

/**
 * Simulation jointe à une demande « Être rappelé » envoyée depuis un simulateur (encadré « Ce résultat vous
 * intéresse ? », partiel partials/simulateurs/rappel). Le serveur ne reprend du navigateur que les choix du client
 * (montant, durée, formule, versements) et refait le calcul avec la grille en vigueur, mêmes formules que site.js :
 * le conseiller reçoit des chiffres fiables même si la page a été modifiée. Résultat gardé dans demandes.donnees.simulation.
 */
class SimulationRappel
{
    public const MONTANT_MIN = 100000;

    public const MONTANT_MAX = 200000000;

    public const DUREE_MAX = 120;

    /** Activités des simulateurs de crédit (valeurs du simulateur rapide, ou libellés du simulateur des fiches). */
    public const ACTIVITES = [
        'commerce' => 'Commerce', 'artisanat' => 'Artisanat / atelier', 'agriculture' => 'Agriculture / élevage',
        'transport' => 'Transport', 'services' => 'Services', 'entreprise' => 'Entreprise (PME)',
    ];

    /**
     * Simulation recalculée d'après les choix envoyés (champs sim_*), ou null si elle est incomplète ou hors limites.
     *
     * @return array<string, mixed>|null
     */
    public static function calculer(array $v): ?array
    {
        return match ($v['sim_type'] ?? null) {
            'credit' => self::credit($v),
            'epargne' => self::epargne($v),
            default => null,
        };
    }

    private static function credit(array $v): ?array
    {
        $montant = (int) ($v['sim_montant'] ?? 0);
        $duree = (int) ($v['sim_duree'] ?? 0);
        if ($montant < self::MONTANT_MIN || $montant > self::MONTANT_MAX || $duree < 1 || $duree > self::DUREE_MAX) {
            return null;
        }
        $grilles = GrillesEnVigueur::courantes();
        // Activité « Entreprise (PME) » : taux du Crédit PME
        $pme = trim((string) ($v['sim_activite'] ?? '')) === 'entreprise';
        $taux = $grilles->tauxCredit($pme) / 100;
        // Même arrondi que site.js (mensualité à la dizaine supérieure)
        $mensualite = (int) (ceil($montant * $taux / (1 - pow(1 + $taux, -$duree)) / 10) * 10);
        $activite = trim((string) ($v['sim_activite'] ?? ''));

        return [
            'type' => 'credit',
            'produit' => 'Crédit',
            'montant' => $montant,
            'duree_mois' => $duree,
            'mensualite' => $mensualite,
            'cout_total' => $mensualite * $duree,
            'activite' => $activite !== '' ? (self::ACTIVITES[$activite] ?? mb_substr($activite, 0, 60)) : null,
            'taux' => $grilles->mentionCredit(),
            'officielle' => $grilles->creditOfficiel(),
        ];
    }

    private static function epargne(array $v): ?array
    {
        $formule = collect(GrillesEnVigueur::courantes()->formulesEpargne())->firstWhere('cle', (string) ($v['sim_produit'] ?? ''));
        $initial = (int) ($v['sim_initial'] ?? 0);
        $versement = ($formule['mode'] ?? null) === 'unique' ? 0 : (int) ($v['sim_versement'] ?? 0);
        $duree = (int) (($formule['duree_fixe'] ?? null) ?: ($v['sim_duree'] ?? 0));
        if (! $formule || $initial < 0 || $versement < 0 || $initial > self::MONTANT_MAX || $versement > self::MONTANT_MAX
            || $duree < 1 || $duree > self::DUREE_MAX || $initial + $versement === 0
            || (empty($formule['duree_fixe']) && ! GrillesEnVigueur::dureeAdmise($formule, $duree))) {
            return null;
        }
        // Capitalisation mensuelle, comme site.js
        $r = (float) $formule['taux'] / 100 / 12;
        $capital = $initial * pow(1 + $r, $duree) + ($r ? $versement * (pow(1 + $r, $duree) - 1) / $r : $versement * $duree);
        $depots = $initial + $versement * $duree;

        return [
            'type' => 'epargne',
            'produit' => $formule['nom'],
            'depot_initial' => $initial,
            'versement_mensuel' => $versement,
            'duree_mois' => $duree,
            'depots' => $depots,
            'capital_estime' => (int) round($capital),
            'interets' => (int) round($capital - $depots),
            'taux' => (! empty($formule['jusqua']) ? 'jusqu’à ' : '').GrillesEnVigueur::pourcentage((float) $formule['taux'], 1).' % par an',
            'officielle' => true,
        ];
    }

    /**
     * Lignes lisibles (fiche du back office, export, e-mail du service : aucune donnée personnelle).
     *
     * @return array<string, string>
     */
    public static function lignes(?array $s): array
    {
        if (! $s) {
            return [];
        }
        $f = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';

        return array_filter($s['type'] === 'credit' ? [
            'Simulation' => 'Crédit',
            'Montant simulé' => $f($s['montant']),
            'Durée' => $s['duree_mois'].' mois',
            'Mensualité estimée' => $f($s['mensualite']),
            'Total à rembourser (hors frais et taxes)' => $f($s['cout_total']),
            'Activité' => $s['activite'] ?? null,
            'Taux appliqué' => $s['taux'].(empty($s['officielle']) ? ' (exemple, non contractuel)' : ''),
        ] : [
            'Simulation' => 'Épargne · '.$s['produit'],
            'Dépôt initial' => $f($s['depot_initial']),
            'Versement mensuel' => $s['versement_mensuel'] ? $f($s['versement_mensuel']) : null,
            'Durée' => $s['duree_mois'].' mois',
            'Total des dépôts' => $f($s['depots']),
            'Capital estimé' => $f($s['capital_estime']),
            'Taux appliqué' => $s['taux'],
        ], fn ($valeur) => filled($valeur));
    }

    /** Résumé d'une ligne (liste du back office) : « Crédit 1 500 000 FCFA · 12 mois » */
    public static function resume(?array $s): ?string
    {
        if (! $s) {
            return null;
        }
        $f = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';

        return $s['type'] === 'credit'
            ? 'Crédit '.$f($s['montant']).' · '.$s['duree_mois'].' mois'
            : $s['produit'].' · '.$s['duree_mois'].' mois';
    }
}
