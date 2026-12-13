<?php

namespace App\Support;

use App\Settings\ParametresSite;

/**
 * Tailles des textes du site (Réglages › Paramètres du site › Tailles des textes), comme la « typographie globale »
 * d'Elementor, mais en proportion de la charte : les titres du site ont des tailles fixes très variées (bandeau,
 * section, carte…) ; une taille unique par niveau aplatirait la mise en page. Chaque niveau reçoit donc une échelle
 * (80 à 130 % ; texte 90 à 120 %, en dessous il deviendrait difficile à lire), appliquée par la propriété CSS zoom :
 * - au contenu des pages (`main` : pages, fiches, actualités ; ni l'en-tête ni le pied de page), et dans l'éditeur ;
 * - texte : seulement les blocs de texte « feuilles » (paragraphe, élément de liste… qui ne contiennent ni autre bloc
 *   de texte ni titre), pour ne jamais agrandir deux fois ;
 * - sur téléphone (≤ 600 px), un agrandissement est limité à 110 % (les grands titres débordaient).
 * Rien n'est écrit avec la charte (100 % partout) : rendu identique.
 */
final class TypographieSite
{
    public const TEXTE = 'p, li, td, th, dd, blockquote, figcaption';

    private const TITRES = 'h1, h2, h3, h4, h5, h6';

    /** Réglage => [sélecteur, libellé, aide]. */
    public const NIVEAUX = [
        'taille_h1' => ['h1', 'Titre principal (H1)', 'Le grand titre en haut de chaque page.'],
        'taille_h2' => ['h2', 'Titres de section (H2)', 'Les titres des sections d’une page.'],
        'taille_titres' => ['h3, h4, h5, h6', 'Petits titres (H3 à H6)', 'Titres des cartes, des questions, des intertitres.'],
        'taille_texte' => [self::TEXTE, 'Texte (paragraphes et listes)', 'Les paragraphes, listes, tableaux et citations.'],
    ];

    public const MAX_TELEPHONE = 110;

    /** Pourcentages proposés : 80 à 130 % pour les titres, 90 à 120 % pour le texte (lisibilité). */
    public static function pourcentages(string $reglage): array
    {
        return $reglage === 'taille_texte' ? range(90, 120, 5) : range(80, 130, 5);
    }

    /** @return array<int, string> */
    public static function options(string $reglage): array
    {
        $options = [];
        foreach (self::pourcentages($reglage) as $p) {
            $options[$p] = $p === 100 ? '100 % (charte ACEP)' : $p.' %';
        }

        return $options;
    }

    /** Valeur à enregistrer : null pour 100 % ou une valeur non proposée (le site garde la charte). */
    public static function aEnregistrer(string $reglage, mixed $valeur): ?int
    {
        $n = is_numeric($valeur) ? (int) $valeur : null;

        return $n !== null && $n !== 100 && in_array($n, self::pourcentages($reglage), true) ? $n : null;
    }

    /** @return array<string, int> échelles en vigueur, 100 par défaut */
    public static function enVigueur(?ParametresSite $parametres = null): array
    {
        $parametres ??= app(ParametresSite::class);
        $valeurs = [];
        foreach (array_keys(self::NIVEAUX) as $reglage) {
            $valeurs[$reglage] = self::aEnregistrer($reglage, $parametres->{$reglage} ?? null) ?? 100;
        }

        return $valeurs;
    }

    /** Styles à placer après la feuille du site ; vide avec la charte. $portee : `main` sur le site, `body` dans l'éditeur. */
    public static function css(?ParametresSite $parametres = null, string $portee = 'main'): string
    {
        $regles = '';
        $telephone = '';
        foreach (self::enVigueur($parametres) as $reglage => $pourcent) {
            if ($pourcent === 100) {
                continue;
            }
            $selecteur = self::selecteur($reglage, $portee);
            $regles .= $selecteur.'{zoom:'.self::facteur($pourcent).'}';
            if ($pourcent > self::MAX_TELEPHONE) {
                $telephone .= $selecteur.'{zoom:'.self::facteur(self::MAX_TELEPHONE).'}';
            }
        }

        return $regles.($telephone !== '' ? '@media (max-width:600px){'.$telephone.'}' : '');
    }

    private static function selecteur(string $reglage, string $portee): string
    {
        $cible = self::NIVEAUX[$reglage][0];
        if ($reglage === 'taille_texte') {
            // Blocs de texte « feuilles » : sans autre bloc de texte ni titre à l'intérieur (jamais deux zooms cumulés)
            return "{$portee} :is({$cible}):not(:has(".self::TEXTE.', '.self::TITRES.'))';
        }

        return "{$portee} :is({$cible})";
    }

    private static function facteur(int $pourcent): string
    {
        return rtrim(rtrim(number_format($pourcent / 100, 2, '.', ''), '0'), '.');
    }
}
