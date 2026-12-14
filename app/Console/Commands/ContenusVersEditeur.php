<?php

namespace App\Console\Commands;

use App\Support\ContenusEditeur;
use Illuminate\Console\Command;

/**
 * Passe les actualités et les fiches produits dans l'éditeur visuel (à la mise en service). Rejouable : un élément
 * déjà passé n'est pas touché, sauf --remplacer (son contenu est refait d'après ses champs ou son ancien texte).
 */
class ContenusVersEditeur extends Command
{
    protected $signature = 'contenus:editeur {--remplacer : refait le contenu des éléments déjà passés dans l’éditeur}';

    protected $description = 'Passe les actualités et les fiches produits dans l’éditeur visuel';

    public function handle(): int
    {
        $resultat = ContenusEditeur::convertirTout((bool) $this->option('remplacer'));
        $this->info("Fiches produits passées dans l’éditeur : {$resultat['produits']} ; actualités : {$resultat['articles']}.");

        return self::SUCCESS;
    }
}
