<?php

namespace App\Filament;

use Filament\Support\Colors\Color;

/**
 * Palettes du back office aux couleurs du site public (maquette définitive, 10/12/2026) : vert #1E5347 (« brand »), vert
 * profond #163F36, menthe #64CAB8, vert d'eau #E3F4EF (« mint-soft »). Alignées le 13/12/2026 sur resources/css/app.css
 * (l'ancienne palette de la v2 était #02564A / #4FC9C0). Écrites à la main : Color::hex() recentre la palette sur une
 * teinte claire, et le niveau 600 (boutons, liens actifs) ne serait plus le vert de la charte.
 */
class CouleursAcep
{
    /** Vert : 600 = #1E5347 (boutons), 700 = #163F36 (vert profond). */
    public static function vert(): array
    {
        return self::palette([
            50 => '#eef7f4', 100 => '#d7ece6', 200 => '#b0d8cd', 300 => '#7fbcac', 400 => '#4f9a88',
            500 => '#2f7666', 600 => '#1e5347', 700 => '#163f36', 800 => '#12342d', 900 => '#0f2a25', 950 => '#081814',
        ]);
    }

    /** Menthe : 400 = #64CAB8, 50 = #E3F4EF (fond « mint-soft » du site). */
    public static function menthe(): array
    {
        return self::palette([
            50 => '#e3f4ef', 100 => '#cdece4', 200 => '#a6dfd3', 300 => '#85d4c5', 400 => '#64cab8',
            500 => '#58b2a2', 600 => '#3f9182', 700 => '#2f7367', 800 => '#285c53', 900 => '#234c45', 950 => '#112b27',
        ]);
    }

    private static function palette(array $hex): array
    {
        return array_map(fn (string $couleur) => Color::convertToOklch($couleur), $hex);
    }
}
