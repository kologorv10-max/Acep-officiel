<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Demandes\DemandeResource;
use App\Filament\Resources\PagesSite\PageSiteResource;
use App\Models\Article;
use App\Models\Demande;
use App\Models\PageSite;
use Filament\Widgets\Widget;

/** Accueil du tableau de bord : salutation, date, raccourcis selon les droits, lien vers le site. */
class Bienvenue extends Widget
{
    protected string $view = 'filament.widgets.bienvenue';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    protected static bool $isDiscovered = false;

    protected function getViewData(): array
    {
        $utilisateur = auth()->user();
        $heure = (int) now()->format('G');
        $raccourcis = array_values(array_filter([
            $utilisateur->can('viewAny', Demande::class) ? ['Demandes à traiter', DemandeResource::getUrl('index', ['tableFilters' => ['statut' => ['values' => ['recue']]]]), 'heroicon-o-inbox-arrow-down'] : null,
            $utilisateur->can('create', PageSite::class) ? ['Nouvelle page', PageSiteResource::getUrl('create'), 'heroicon-o-document-plus'] : null,
            $utilisateur->can('create', Article::class) ? ['Nouvelle actualité', ArticleResource::getUrl('create'), 'heroicon-o-newspaper'] : null,
            $utilisateur->can('viewAny', PageSite::class) ? ['Pages du site', PageSiteResource::getUrl('index'), 'heroicon-o-rectangle-stack'] : null,
        ]));

        return [
            'salutation' => ($heure < 18 ? 'Bonjour' : 'Bonsoir').', '.str($utilisateur->name)->before(' '),
            'date' => ucfirst(now()->locale('fr')->translatedFormat('l j F Y')),
            'raccourcis' => $raccourcis,
            'site' => url('/'),
        ];
    }
}
