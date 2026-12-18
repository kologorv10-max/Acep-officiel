<?php

namespace Database\Seeders;

use App\Models\ConditionTarifaire;
use Illuminate\Database\Seeder;

/**
 * Conditions tarifaires de départ (database/data/conditions-tarifaires.json, PDF signé du 06/01/2025). Rejouable :
 * importées seulement dans une table vide (une ligne modifiée ou supprimée au back office n'est jamais recréée).
 */
class ConditionTarifaireSeeder extends Seeder
{
    public function run(): void
    {
        if (ConditionTarifaire::query()->exists()) {
            return;
        }
        $donnees = json_decode((string) file_get_contents(database_path('data/conditions-tarifaires.json')), true);
        foreach ($donnees['conditions'] as $ordre => $ligne) {
            $details = $ligne['details'] ?? [];
            ConditionTarifaire::create([
                'tableau' => $ligne['tableau'],
                'cle' => $ligne['cle'],
                'libelle' => ['fr' => $ligne['libelle']],
                'detail_1' => isset($details[0]) ? ['fr' => $details[0]] : null,
                'detail_2' => isset($details[1]) ? ['fr' => $details[1]] : null,
                'detail_3' => isset($details[2]) ? ['fr' => $details[2]] : null,
                'valeur' => ['fr' => $ligne['valeur']],
                'produits' => $ligne['produits'] ?? [],
                'publie' => $ligne['publie'] ?? true,
                'ordre' => $ordre + 1,
            ]);
        }
    }
}
