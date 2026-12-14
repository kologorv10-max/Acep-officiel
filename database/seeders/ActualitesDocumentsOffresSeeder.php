<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Document;
use App\Models\OffreEmploi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Données de départ de l'étape 3c (database/data/{articles,documents,offres}.json) : les 6 actualités et les
 * 3 recrutements réels d'acep-bf.com (repris du projet Acep-Burkina), les 3 PDF publiés (database/data/documents/,
 * copiés sur le disque privé). Rejouable : une entrée existante (même slug) n'est jamais modifiée.
 */
class ActualitesDocumentsOffresSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->lire('articles') as $a) {
            Article::withTrashed()->firstOrCreate(['slug' => $a['slug']], $this->traduire($a, (new Article)->translatable));
        }

        foreach ($this->lire('documents') as $d) {
            if (Document::where('slug', $d['slug'])->exists()) {
                continue;
            }
            $source = database_path('data/documents/'.$d['fichier']);
            $chemin = 'documents/'.$d['fichier'];
            if (is_file($source) && ! Storage::disk(Document::DISQUE)->exists($chemin)) {
                Storage::disk(Document::DISQUE)->put($chemin, file_get_contents($source));
            }
            Document::create($this->traduire(['fichier' => is_file($source) ? $chemin : null, 'nom_fichier' => $d['fichier']] + $d, (new Document)->translatable));
        }

        foreach ($this->lire('offres') as $o) {
            OffreEmploi::firstOrCreate(['slug' => $o['slug']], $this->traduire($o, (new OffreEmploi)->translatable));
        }
    }

    private function lire(string $nom): array
    {
        return json_decode(file_get_contents(database_path("data/$nom.json")), true, flags: JSON_THROW_ON_ERROR);
    }

    /** Champs traduits : valeur française seule ; champs vides retirés. */
    private function traduire(array $valeurs, array $traduits): array
    {
        foreach ($traduits as $champ) {
            if (blank($valeurs[$champ] ?? null)) {
                unset($valeurs[$champ]);
            } else {
                $valeurs[$champ] = ['fr' => $valeurs[$champ]];
            }
        }

        return $valeurs;
    }
}
