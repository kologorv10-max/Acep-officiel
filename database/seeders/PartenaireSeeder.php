<?php

namespace Database\Seeders;

use App\Models\Partenaire;
use Illuminate\Database\Seeder;

/**
 * Partenaires de départ (database/data/partenaires.json : les 9 logos de Qui sommes-nous, dont les 7 du bandeau de
 * l'accueil). Rejouable : rien n'est fait si la table contient déjà des partenaires (saisie du back office gardée).
 */
class PartenaireSeeder extends Seeder
{
    public function run(): void
    {
        if (Partenaire::query()->exists()) {
            return;
        }
        $donnees = json_decode(file_get_contents(database_path('data/partenaires.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($donnees as $rang => $p) {
            Partenaire::create(['nom' => $p['nom'], 'logo' => $p['logo'], 'accueil' => $p['accueil'], 'publie' => true, 'ordre' => $rang + 1]);
        }
    }
}
