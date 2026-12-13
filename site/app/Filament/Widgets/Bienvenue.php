<?php

namespace App\Filament\Widgets;

use App\Enums\StatutDemande;
use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Candidatures\CandidatureResource;
use App\Filament\Resources\Demandes\DemandeResource;
use App\Filament\Resources\PagesSite\PageSiteResource;
use App\Filament\Resources\Produits\ProduitResource;
use App\Models\Article;
use App\Models\Candidature;
use App\Models\Demande;
use App\Models\PageSite;
use App\Models\Produit;
use App\Support\SyntheseBackOffice as S;
use Filament\Widgets\Widget;

/**
 * Bandeau d'accueil du tableau de bord : date, salutation, résumé du jour (ce qui attend la personne connectée, selon
 * ses droits), « Voir le site » et raccourcis (5 au plus, selon les droits).
 */
class Bienvenue extends Widget
{
    protected string $view = 'filament.widgets.bienvenue';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected function getViewData(): array
    {
        $u = auth()->user();
        $heure = (int) now()->format('G');

        $raccourcis = array_values(array_filter([
            $u->can('viewAny', Demande::class) ? ['Demandes à traiter', DemandeResource::getUrl('index', ['tableFilters' => ['statut' => ['values' => [StatutDemande::Recue->value]]]]), 'heroicon-o-inbox-arrow-down'] : null,
            $u->can('viewAny', Candidature::class) ? ['Candidatures', CandidatureResource::getUrl('index'), 'heroicon-o-identification'] : null,
            $u->can('create', Article::class) ? ['Nouvelle actualité', ArticleResource::getUrl('create'), 'heroicon-o-newspaper'] : null,
            $u->can('viewAny', PageSite::class) ? ['Pages du site', PageSiteResource::getUrl('index'), 'heroicon-o-rectangle-stack'] : null,
            $u->can('viewAny', Produit::class) ? ['Produits et services', ProduitResource::getUrl('index'), 'heroicon-o-squares-2x2'] : null,
        ]));

        return [
            'salutation' => ($heure < 18 ? 'Bonjour' : 'Bonsoir').', '.str($u->name)->before(' '),
            'date' => ucfirst(now()->locale('fr')->translatedFormat('l j F Y')),
            'resume' => $this->resume($u),
            'raccourcis' => array_slice($raccourcis, 0, 5),
            'site' => url('/'),
        ];
    }

    /** Une phrase : ce qui attend la personne connectée (nombres en gras ; aucun texte saisi par un visiteur). */
    private function resume($u): string
    {
        $morceaux = [];
        if ($u->can('viewAny', Demande::class)) {
            $n = S::demandesATraiter();
            $retard = S::demandesEnRetard();
            $morceaux[] = $n
                ? '<strong>'.$n.' demande'.($n > 1 ? 's' : '').'</strong> à traiter'.($retard ? ', dont '.$retard.' en attente depuis plus de '.S::JOURS_RETARD.' jours' : '')
                : 'aucune demande en attente';
        }
        if ($u->can('viewAny', Candidature::class) && ($c = S::candidaturesAEtudier())) {
            $morceaux[] = '<strong>'.$c.' candidature'.($c > 1 ? 's' : '').'</strong> à étudier';
        }
        if ($u->can('viewAny', PageSite::class) && ($p = S::pagesNonPubliees()->count())) {
            $morceaux[] = '<strong>'.$p.' page'.($p > 1 ? 's' : '').'</strong> avec des modifications non publiées';
        }

        if (! $morceaux) {
            return 'Bienvenue dans le back office d’ACEP Burkina.';
        }
        $dernier = array_pop($morceaux);
        $phrase = $morceaux ? implode(', ', $morceaux).' et '.$dernier : $dernier;

        return 'Aujourd’hui : '.$phrase.'.';
    }
}
