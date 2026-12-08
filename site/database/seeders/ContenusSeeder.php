<?php

namespace Database\Seeders;

use App\Models\Agence;
use App\Models\QuestionFaq;
use Illuminate\Database\Seeder;

/**
 * Contenus de départ (database/data/*.json) : agences vérifiées, questions fréquentes. Rejouable : un élément déjà
 * présent (même identifiant ou même question) n'est jamais modifié, pour ne pas écraser une saisie du back office.
 */
class ContenusSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->donnees('agences') as $a) {
            Agence::firstOrCreate(['slug' => $a['slug']], [
                'nom' => ['fr' => $a['nom']], 'ville' => $a['ville'], 'quartier' => ['fr' => $a['quartier']],
                'telephone' => $a['telephone'], 'lat' => $a['lat'], 'lng' => $a['lng'],
                'gps_verifie' => $a['gps_verifie'], 'est_siege' => $a['est_siege'], 'ordre' => $a['ordre'],
            ]);
        }

        foreach ($this->donnees('faq') as $q) {
            if (QuestionFaq::where('question->fr', $q['question'])->exists()) {
                continue;
            }
            QuestionFaq::create([
                'theme' => $q['theme'], 'icone' => $q['icone'], 'question' => ['fr' => $q['question']],
                'reponse' => ['fr' => $q['reponse']], 'accueil' => $q['accueil'], 'ordre' => $q['ordre'],
            ]);
        }
    }

    private function donnees(string $nom): array
    {
        return json_decode(file_get_contents(database_path("data/$nom.json")), true, flags: JSON_THROW_ON_ERROR);
    }
}
