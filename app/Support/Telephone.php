<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Numéros de téléphone saisis par les visiteurs (audit du 19/12/2026) : 8 chiffres burkinabè, avec ou sans +226
 * (même répété : le tiroir « Être rappelé » affiche déjà l'indicatif), ou numéro étranger écrit avec + ou 00.
 * Enregistrés sous une seule forme : « +226 70 12 34 56 ». Même règle dans site.js (`telephoneValide`).
 */
class Telephone
{
    /** Numéro mis en forme, ou null s'il n'est pas valable. */
    public static function normaliser(?string $saisie): ?string
    {
        $saisie = trim((string) $saisie);
        if (! preg_match('/^[\d\s.()+\/-]+$/', $saisie)) {
            return null;
        }
        $chiffres = preg_replace('/\D/', '', $saisie);
        $international = str_starts_with($saisie, '+') || str_starts_with($chiffres, '00');
        $chiffres = str_starts_with($chiffres, '00') && strlen($chiffres) > 8 ? substr($chiffres, 2) : $chiffres;
        while (strlen($chiffres) > 8 && str_starts_with($chiffres, '226')) {
            $chiffres = substr($chiffres, 3);
            $international = false;
        }
        if (strlen($chiffres) === 8 && ! $international) {
            return '+226 '.implode(' ', str_split($chiffres, 2));
        }

        return $international && strlen($chiffres) >= 9 && strlen($chiffres) <= 15 ? '+'.$chiffres : null;
    }

    /**
     * Recherche dans une liste : chiffres comparés sans tenir compte des espaces ni de l'indicatif. Ajoute une
     * condition « ou » ; rien si la recherche n'est pas un numéro (au moins 4 chiffres, aucune lettre).
     */
    public static function chercher(Builder $query, string $terme, string $colonne = 'telephone'): Builder
    {
        $chiffres = preg_replace('/\D/', '', $terme);
        if (strlen($chiffres) < 4 || preg_match('/\p{L}/u', $terme)) {
            return $query;
        }
        $chiffres = strlen($chiffres) > 8 ? substr($chiffres, -8) : $chiffres;
        $sql = $query->getQuery()->getGrammar()->wrap($query->qualifyColumn($colonne));
        foreach ([' ', '.', '-', '(', ')'] as $signe) {
            $sql = "REPLACE({$sql}, '{$signe}', '')";
        }

        return $query->orWhereRaw("{$sql} LIKE ?", ["%{$chiffres}%"]);
    }
}
