<?php

namespace App\Filament;

use Filament\Support\Colors\Color;

/**
 * Palettes du back office aux couleurs de la maquette officielle (v2) : vert #1E5347 (« brand »), vert profond
 * #163F36, menthe #64CAB8. Écrites à la main : Color::hex() recentre la palette sur une teinte claire, et le niveau 600
 * (boutons, liens actifs) ne serait plus le vert de la charte (constaté sur le projet Acep-Burkina).
 */
class CouleursAcep
{
    /** Vert : 600 = #1E5347 (boutons), 700 = #163F36 (vert profond). */
    public static function vert(): array
    {
        return self::palette([
            50 => '#eef7f4', 100 => '#d5ece5', 200 => '#acd8cb', 300 => '#7cbcaa', 400 => '#4c9a86',
            500 => '#2d7564', 600 => '#1e5347', 700 => '#163f36', 800 => '#12342d', 900 => '#0f2a25', 950 => '#081814',
        ]);
    }

    /** Menthe : 400 = #64CAB8, 50 = #E3F4EF (fond « mint-soft » de la maquette). */
    public static function menthe(): array
    {
        return self::palette([
            50 => '#e3f4ef', 100 => '#cdeee6', 200 => '#a6e0d4', 300 => '#82d4c5', 400 => '#64cab8',
            500 => '#55bba9', 600 => '#3f9a8a', 700 => '#347b70', 800 => '#2d625a', 900 => '#28514b', 950 => '#13302c',
        ]);
    }

    private static function palette(array $hex): array
    {
        return array_map(fn (string $couleur) => Color::convertToOklch($couleur), $hex);
    }
}
