<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Villes du réseau (17 agences, données officielles d'ACEP du 12/12/2026) : les pages de l'éditeur reprises du code
 * (Accueil, Qui sommes-nous, Contact) ne citaient que les 5 villes d'avant. Mêmes corrections que dans leurs gabarits ;
 * version en ligne, brouillon et projet de l'éditeur.
 */
return new class extends Migration
{
    private const REMPLACEMENTS = [
        'Ouagadougou, Bobo-Dioulasso, Koudougou, Kaya, Ouahigouya<' => 'Ouagadougou, Bobo-Dioulasso, Koudougou, Kaya, Ouahigouya, Banfora, Pouytenga, Koupéla<',
        'Ouagadougou, Bobo-Dioulasso, Koudougou, Kaya et Ouahigouya' => 'Ouagadougou, Bobo-Dioulasso, Koudougou, Kaya, Ouahigouya, Banfora, Pouytenga et Koupéla',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('pages_site')) {
            return;
        }
        $colonnes = ['html', 'brouillon_html', 'brouillon_projet'];
        foreach (DB::table('pages_site')->get(['id', ...$colonnes]) as $page) {
            $modifs = [];
            foreach ($colonnes as $c) {
                if (is_string($page->$c) && ($nouveau = strtr($page->$c, self::REMPLACEMENTS)) !== $page->$c) {
                    $modifs[$c] = $nouveau;
                }
            }
            if ($modifs) {
                DB::table('pages_site')->where('id', $page->id)->update($modifs);
            }
        }
    }

    public function down(): void {}
};
