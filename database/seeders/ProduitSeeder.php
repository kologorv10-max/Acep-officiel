<?php

namespace Database\Seeders;

use App\Models\Produit;
use Illuminate\Database\Seeder;

/** Fiches de départ (database/data/produits.json, tirées de la maquette corrigée) ; rejouable, ne touche pas une fiche existante. */
class ProduitSeeder extends Seeder
{
    public function run(): void
    {
        $fiches = json_decode(file_get_contents(database_path('data/produits.json')), true, flags: JSON_THROW_ON_ERROR);
        $traduits = (new Produit)->translatable;

        foreach ($fiches as $fiche) {
            if (Produit::withTrashed()->where('slug', $fiche['slug'])->exists()) {
                continue;
            }
            foreach ($traduits as $champ) {
                if (($fiche[$champ] ?? null) === null || $fiche[$champ] === []) {
                    unset($fiche[$champ]);
                } else {
                    $fiche[$champ] = ['fr' => $fiche[$champ]];
                }
            }
            Produit::create($fiche);
        }
    }
}
