<?php

namespace App\Console\Commands;

use App\Support\TraductionContenus;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

/**
 * Version anglaise des contenus d'après le dictionnaire database/data/traductions/en/*.json (TraductionContenus).
 *   php artisan contenus:traduire                       remplit l'anglais des contenus qui n'en ont pas encore
 *   php artisan contenus:traduire --remplacer           refait aussi l'anglais déjà écrit (écrase les retouches)
 *   php artisan contenus:traduire --relever=fichier     liste les textes sans traduction (JSON), sans rien écrire
 * Un contenu dont un texte manque au dictionnaire reste en français (bandeau « not yet available in English »).
 */
class TraduireContenus extends Command
{
    protected $signature = 'contenus:traduire {--remplacer : refaire aussi l\'anglais déjà écrit} {--relever= : fichier JSON des textes à traduire}';

    protected $description = 'Remplit la version anglaise des contenus (pages, fiches, FAQ, actualités…) d’après le dictionnaire';

    public function handle(): int
    {
        $traduction = new TraductionContenus;
        $releve = [];
        $ecrits = $gardes = $incomplets = 0;

        foreach (TraductionContenus::MODELES as $classe => $champs) {
            foreach ($classe::query()->orderBy('id')->get() as $modele) {
                /** @var Model $modele */
                $nom = class_basename($classe).' '.($modele->slug ?? $modele->cle ?? $modele->id);
                $avant = array_keys($traduction->manquants);
                $valeurs = $traduction->pourModele($modele);

                if ($this->option('relever')) {
                    foreach (array_diff(array_keys($traduction->manquants), $avant) as $texte) {
                        $releve[$nom][$texte] = '';
                    }

                    continue;
                }
                if ($valeurs === null) {
                    $incomplets++;
                    $this->line("  incomplet : $nom");

                    continue;
                }
                if (! $this->option('remplacer') && $this->dejaTraduit($modele, array_keys($valeurs))) {
                    $gardes++;

                    continue;
                }
                foreach ($valeurs as $champ => $valeur) {
                    $modele->setTranslation($champ, 'en', $valeur);
                }
                $modele->saveQuietly();
                $ecrits++;
            }
        }

        if ($this->option('relever')) {
            file_put_contents($this->option('relever'), json_encode($releve, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
            $this->info(count(array_unique(array_merge(...array_map('array_keys', array_values($releve) ?: [[]])))).' textes à traduire, dans '.count($releve).' contenus : '.$this->option('relever'));

            return self::SUCCESS;
        }
        $this->info("Anglais écrit : $ecrits contenus ; déjà traduits, gardés : $gardes ; incomplets (restés en français) : $incomplets.");

        return self::SUCCESS;
    }

    private function dejaTraduit(Model $modele, array $champs): bool
    {
        foreach ($champs as $champ) {
            if (! in_array($champ, ['css', 'brouillon_css', 'brouillon_projet', 'brouillon_html'], true)
                && filled($modele->getTranslation($champ, 'en', false))) {
                return true;
            }
        }

        return false;
    }
}
