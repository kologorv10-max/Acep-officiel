<?php

namespace App\Filament\Widgets;

use App\Enums\StatutCandidature;
use App\Enums\StatutDemande;
use App\Filament\Resources\Candidatures\CandidatureResource;
use App\Filament\Resources\Demandes\DemandeResource;
use App\Filament\Resources\PagesSite\PageSiteResource;
use App\Filament\Resources\Produits\ProduitResource;
use App\Models\Article;
use App\Models\Candidature;
use App\Models\Demande;
use App\Models\PageSite;
use App\Models\Produit;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Quatre chiffres clés, selon les droits : dossiers à traiter (courbe des 14 derniers jours), candidatures, site. */
class Indicateurs extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $u = auth()->user();
        $stats = [];

        if ($u->can('viewAny', Demande::class)) {
            $parJour = Demande::query()->where('created_at', '>=', today()->subDays(13))->get(['created_at'])
                ->countBy(fn (Demande $d) => $d->created_at->toDateString());
            $courbe = collect(range(13, 0))->map(fn ($n) => $parJour[today()->subDays($n)->toDateString()] ?? 0)->all();
            $recues = Demande::where('statut', StatutDemande::Recue)->count();
            $semaine = array_sum(array_slice($courbe, -7));
            $stats[] = Stat::make('Demandes à traiter', $recues)
                ->description($semaine.' reçue'.($semaine > 1 ? 's' : '').' ces 7 derniers jours')
                ->descriptionIcon('heroicon-m-inbox-arrow-down')
                ->chart($courbe)->color($recues ? 'warning' : 'success')
                ->url(DemandeResource::getUrl('index'));
        }
        if ($u->can('viewAny', Candidature::class)) {
            $aEtudier = Candidature::where('statut', StatutCandidature::Recue)->count();
            $stats[] = Stat::make('Candidatures à étudier', $aEtudier)
                ->description(Candidature::count().' au total')->descriptionIcon('heroicon-m-identification')
                ->color($aEtudier ? 'warning' : 'gray')->url(CandidatureResource::getUrl('index'));
        }
        if ($u->can('viewAny', PageSite::class)) {
            $stats[] = Stat::make('Pages en ligne', PageSite::query()->publiees()->count())
                ->description(PageSite::count().' pages dans l’éditeur')->descriptionIcon('heroicon-m-rectangle-stack')
                ->color('primary')->url(PageSiteResource::getUrl('index'));
        }
        if ($u->can('viewAny', Produit::class)) {
            $stats[] = Stat::make('Produits et actualités', Produit::query()->publies()->count().' · '.Article::visibles()->count())
                ->description('fiches publiées · actualités en ligne')->descriptionIcon('heroicon-m-squares-2x2')
                ->color('info')->url(ProduitResource::getUrl('index'));
        }

        return $stats;
    }

    protected function getColumns(): int
    {
        return max(1, min(4, count($this->getCachedStats())));
    }
}
