<?php

namespace App\Support;

use App\Settings\ParametresSite;

/**
 * Couleurs du site modifiables (Réglages › Paramètres du site › Couleurs, comme les « couleurs globales » d'Elementor) :
 * une couleur principale (vert, #1E5347) et une secondaire (turquoise, #64CAB8) de la maquette définitive ; vides = ces couleurs.
 *
 * css() redéfinit les jetons de Tailwind (--color-brand…, resources/css/app.css) et les variables de la maquette
 * (--brand…, maquette.css), nuances tirées par color-mix() ; rien n'est écrit avec la charte (rendu identique).
 * problemes() refuse une paire de couleurs peu lisible (contraste WCAG AA, 4,5:1) sur les associations du site.
 * L'éditeur visuel propose ces couleurs (variables) : elles suivent les Réglages.
 */
class CouleursSite
{
    public const PRINCIPALE = '#1E5347';

    public const SECONDAIRE = '#64CAB8';

    /** Couleurs proposées dans l'éditeur visuel : valeur CSS => libellé (variables : elles suivent les Réglages). */
    public const PALETTE = [
        'var(--color-brand)' => 'Couleur principale',
        'var(--color-brand-deep)' => 'Principale foncée',
        'var(--color-mint)' => 'Couleur secondaire',
        'var(--color-mint-soft)' => 'Secondaire pâle',
        'var(--color-ink)' => 'Texte',
        'var(--color-muted)' => 'Texte secondaire',
        'var(--color-cream)' => 'Crème',
        'var(--color-anthracite)' => 'Anthracite',
        '#ffffff' => 'Blanc',
    ];

    /** Couleurs en vigueur : [principale, secondaire] (« #RRGGBB »). */
    public static function enVigueur(?ParametresSite $parametres = null): array
    {
        $parametres ??= app(ParametresSite::class);

        return [
            self::normaliser($parametres->couleur_principale) ?? self::PRINCIPALE,
            self::normaliser($parametres->couleur_secondaire) ?? self::SECONDAIRE,
        ];
    }

    /** « #rrggbb » en majuscules, ou null si la valeur n'est pas une couleur. */
    public static function normaliser(?string $couleur): ?string
    {
        $couleur = trim((string) $couleur);
        if (preg_match('/^#?([0-9a-f]{3})$/i', $couleur, $m)) {
            $couleur = '#'.preg_replace('/(.)/', '$1$1', $m[1]);
        }

        return preg_match('/^#?([0-9a-f]{6})$/i', $couleur, $m) ? '#'.strtoupper($m[1]) : null;
    }

    /** Valeur à enregistrer : vide si c'est la couleur de la charte. */
    public static function aEnregistrer(?string $couleur, string $charte): ?string
    {
        $couleur = self::normaliser($couleur);

        return $couleur === null || $couleur === $charte ? null : $couleur;
    }

    /** Styles à placer après la feuille du site ; vide avec les couleurs de la charte. */
    public static function css(?ParametresSite $parametres = null): string
    {
        [$p, $s] = self::enVigueur($parametres);
        if ($p === self::PRINCIPALE && $s === self::SECONDAIRE) {
            return '';
        }

        return ':root{'.self::declarations($p, $s).'}';
    }

    /** Déclarations des variables pour une paire de couleurs. */
    public static function declarations(string $p, string $s): string
    {
        $fonce = "color-mix(in srgb,{$p} 75%,#000)";
        $pale = "color-mix(in srgb,{$s} 15%,#fff)";

        return implode(';', [
            "--color-brand:{$p}", "--color-brand-deep:{$fonce}", "--color-brand-line:color-mix(in srgb,{$p} 82%,#fff)",
            "--color-mint:{$s}", "--color-mint-soft:{$pale}", "--color-mint-hover:color-mix(in srgb,{$s} 88%,#000)",
            "--brand:{$p}", "--brand-deep:{$fonce}", "--mint:{$s}", "--mint-soft:{$pale}",
        ]);
    }

    /**
     * Associations peu lisibles d'une paire de couleurs (contraste inférieur à 4,5:1), en phrases.
     *
     * @return list<string>
     */
    public static function problemes(string $p, string $s): array
    {
        $fonce = self::melanger($p, '#000000', 0.75);
        $pale = self::melanger($s, '#FFFFFF', 0.15);
        $paires = [
            'le texte blanc sur la couleur principale (boutons, bandeaux)' => ['#FFFFFF', $p],
            'la couleur principale sur la secondaire pâle (liens, pastilles)' => [$p, $pale],
            'la couleur secondaire sur la principale foncée (pied de page)' => [$s, $fonce],
            'la principale foncée sur la secondaire (boutons secondaires)' => [$fonce, $s],
        ];
        $problemes = [];
        foreach ($paires as $usage => [$texte, $fond]) {
            $ratio = self::contraste($texte, $fond);
            if ($ratio < 4.5) {
                $problemes[] = 'Peu lisible : '.$usage.' (contraste de '.number_format($ratio, 1, ',', ' ').':1, il faut au moins 4,5:1).';
            }
        }

        return $problemes;
    }

    /** Mélange comme color-mix(in srgb, a part%, b). */
    public static function melanger(string $a, string $b, float $part): string
    {
        $ca = self::rgb($a);
        $cb = self::rgb($b);

        return sprintf('#%02X%02X%02X', ...array_map(fn ($i) => (int) round($ca[$i] * $part + $cb[$i] * (1 - $part)), [0, 1, 2]));
    }

    /** Rapport de contraste WCAG entre deux couleurs. */
    public static function contraste(string $a, string $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    private static function luminance(string $couleur): float
    {
        $canaux = array_map(function (int $c) {
            $c /= 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, self::rgb($couleur));

        return 0.2126 * $canaux[0] + 0.7152 * $canaux[1] + 0.0722 * $canaux[2];
    }

    private static function rgb(string $couleur): array
    {
        $hex = ltrim((string) self::normaliser($couleur), '#') ?: '000000';

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }
}
