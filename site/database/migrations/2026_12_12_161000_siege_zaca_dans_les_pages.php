<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Siège officiel à Zaca, avenue Yennenga (FAQ officielle d'ACEP, 12/12/2026) : les pages de l'éditeur reprises du code
 * (Agences, Contact, Mentions légales) citaient encore le siège de Koulouba. Mêmes corrections que dans leurs gabarits
 * Blade ; version en ligne, brouillon et projet de l'éditeur.
 */
return new class extends Migration
{
    private const REMPLACEMENTS = [
        'Le siège — Koulouba, Ouagadougou' => 'Le siège — Zaca, Ouagadougou',
        '>Koulouba, Ouagadougou<' => '>Zaca, Ouagadougou<',
        'Siège (agence de Koulouba)' => 'Siège (agence de Zaca)',
        'En face du Commissariat central, Ouagadougou' => 'Avenue Yennenga, Zaca, Ouagadougou',
        'Siège : en face du Commissariat central de police, Koulouba, Ouagadougou, Burkina Faso.' => 'Siège : avenue Yennenga, quartier Zaca, Ouagadougou, Burkina Faso.',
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
