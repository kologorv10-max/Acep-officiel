<?php

namespace App\Filament;

use Filament\Support\Colors\Color;

/**
 * Palettes du back office aux couleurs de la maquette officielle (v2, brandbook ACEP) : vert pin #02564A (« brand »), vert profond
 * #01403A, turquoise #4FC9C0. Écrites à la main : Color::hex() recentre la palette sur une teinte claire, et le niveau 600
 * (boutons, liens actifs) ne serait plus le vert de la charte (constaté sur le projet Acep-Burkina).
 */
class CouleursAcep
{
    /** Vert pin : 600 = #02564A (boutons), 700 = #01403A (vert profond). */
    public static function vert(): array
    {
        return self::palette([
            50 => '#effaf8', 100 => '#d6f2ed', 200 => '#ade3da', 300 => '#78cdc1', 400 => '#3eae9f',
            500 => '#0f7d6f', 600 => '#02564a', 700 => '#01403a', 800 => '#033f38', 900 => '#02362f', 950 => '#011f1b',
        ]);
    }

    /** Turquoise : 400 = #4FC9C0, 50 = #E3F5F3 (fond « mint-soft » de la maquette). */
    public static function menthe(): array
    {
        return self::palette([
            50 => '#e3f5f3', 100 => '#d5f4f1', 200 => '#ace8e3', 300 => '#7ad8d0', 400 => '#4fc9c0',
            500 => '#3db8af', 600 => '#238a83', 700 => '#1f6f6a', 800 => '#1d5956', 900 => '#1b4a47', 950 => '#0b2b29',
        ]);
    }

    private static function palette(array $hex): array
    {
        return array_map(fn (string $couleur) => Color::convertToOklch($couleur), $hex);
    }
}
