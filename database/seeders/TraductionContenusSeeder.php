<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Version anglaise des contenus d'après le dictionnaire database/data/traductions/en (commande contenus:traduire).
 * Rejouable : l'anglais déjà écrit (ou retouché au back office) n'est pas touché.
 */
class TraductionContenusSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('contenus:traduire');
    }
}
