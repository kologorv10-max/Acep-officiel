<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Numéros de dossier uniques et séquentiels par année : CRE-2026-000001. Attribution atomique (verrou de ligne dans une
 * transaction) : deux dépôts simultanés ne reçoivent jamais le même numéro.
 */
class Numerotation
{
    public static function suivant(string $prefixe): string
    {
        $annee = (int) now()->format('Y');

        $valeur = DB::transaction(function () use ($prefixe, $annee) {
            DB::table('compteurs')->insertOrIgnore(['prefixe' => $prefixe, 'annee' => $annee, 'valeur' => 0]);
            $ligne = DB::table('compteurs')->where(['prefixe' => $prefixe, 'annee' => $annee])->lockForUpdate()->first();
            DB::table('compteurs')->where(['prefixe' => $prefixe, 'annee' => $annee])->update(['valeur' => $ligne->valeur + 1]);

            return $ligne->valeur + 1;
        });

        return sprintf('%s-%d-%06d', $prefixe, $annee, $valeur);
    }
}
