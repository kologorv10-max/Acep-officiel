<?php

namespace App\Filament\Concerns;

use App\Support\Telephone;
use Illuminate\Database\Eloquent\Builder;

/** Recherche globale : un numéro de téléphone se retrouve avec ou sans espaces, avec ou sans +226. */
trait ChercheTelephone
{
    protected static function applyGlobalSearchAttributeConstraint(Builder $query, string $search, array $searchAttributes, bool &$isFirst): Builder
    {
        $query = parent::applyGlobalSearchAttributeConstraint($query, $search, $searchAttributes, $isFirst);

        return in_array('telephone', $searchAttributes, true) ? Telephone::chercher($query, $search) : $query;
    }
}
