<?php

namespace App\Console\Commands;

use App\Models\PageSite;
use App\Support\PagesRemplacables;
use Illuminate\Console\Command;

/**
 * Reprend des pages du code dans l'éditeur visuel (à la mise en service ou après une évolution d'un gabarit).
 * Sans adresse : toutes les pages reprenables. Une page déjà dans l'éditeur n'est pas touchée, sauf --remplacer
 * (son brouillon est refait d'après le gabarit). --publier met en ligne les pages reprises par la commande.
 */
class ReprendrePages extends Command
{
    protected $signature = 'pages:reprendre {pages?* : slugs des pages (accueil, credit, faq…)} {--publier : met en ligne les pages reprises} {--remplacer : refait le brouillon d’une page déjà dans l’éditeur}';

    protected $description = 'Reprend des pages du site dans l’éditeur visuel, à la même adresse';

    public function handle(): int
    {
        $pages = $this->argument('pages') ?: array_keys(PagesRemplacables::PAGES);
        $inconnues = array_values(array_filter($pages, fn ($slug) => ! PagesRemplacables::existe($slug)));
        if ($inconnues) {
            $this->error('Pages inconnues : '.implode(', ', $inconnues).'. Pages reprenables : '.implode(', ', array_keys(PagesRemplacables::PAGES)).'.');

            return self::FAILURE;
        }

        foreach ($pages as $slug) {
            $existait = PageSite::query()->where('slug', $slug)->exists();
            $traitee = ! $existait || $this->option('remplacer');
            $page = PageSite::reprendre($slug, publier: $traitee && $this->option('publier'), remplacer: (bool) $this->option('remplacer'));
            $this->line(sprintf('%-18s %s', $slug, $traitee ? ($page->estEnLigne() ? 'reprise et publiée' : 'reprise (brouillon)') : 'déjà dans l’éditeur : inchangée'));
        }

        return self::SUCCESS;
    }
}
