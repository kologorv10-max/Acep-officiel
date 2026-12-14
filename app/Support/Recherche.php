<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Recherches propres aux listes du back office (`->searchable(query: …)`) : même règle que la recherche de Filament
 * (`search_collation` de config/database.php), sans distinction de majuscules ni d'accents, y compris dans les
 * colonnes json des textes traduits. Macros `whereContient` / `orWhereContient` (AppServiceProvider).
 */
class Recherche
{
    public static function brancher(): void
    {
        Builder::macro('whereContient', fn (string $colonne, string $terme, string $boolean = 'and') => Recherche::appliquer($this, $colonne, $terme, $boolean));
        Builder::macro('orWhereContient', fn (string $colonne, string $terme) => Recherche::appliquer($this, $colonne, $terme, 'or'));
    }

    public static function appliquer(Builder $requete, string $colonne, string $terme, string $boolean = 'and'): Builder
    {
        $connexion = $requete->getConnection();
        $motif = '%'.addcslashes(trim($terme), '\\%_').'%';
        $collation = $connexion->getConfig('search_collation');

        if (! in_array($connexion->getDriverName(), ['mysql', 'mariadb'], true) || blank($collation)) {
            // SQLite (tests) : LIKE ignore déjà les majuscules des lettres non accentuées
            return $requete->where($requete->qualifyColumn($colonne), 'like', $motif, $boolean);
        }

        $colonne = $connexion->getQueryGrammar()->wrap($requete->qualifyColumn($colonne));

        return $requete->whereRaw("{$colonne} collate {$collation} like ?", [$motif], $boolean);
    }
}
