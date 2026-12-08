<?php

namespace App\Filament\Concerns;

use Illuminate\Support\Str;

/**
 * Titres des écrans à la française : majuscule au premier mot seulement (« Produits et services »,
 * « Offres d'emploi »), au lieu de la casse anglaise de Filament (« Produits Et Services »).
 */
trait LibellesFrancais
{
    public static function getTitleCaseModelLabel(): string
    {
        return Str::ucfirst(static::getModelLabel());
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return Str::ucfirst(static::getPluralModelLabel());
    }
}
