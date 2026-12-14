<?php

namespace App\Filament\Widgets;

use App\Enums\StatutCandidature;
use App\Enums\StatutDemande;
use App\Filament\Resources\Candidatures\CandidatureResource;
use App\Filament\Resources\Demandes\DemandeResource;
use App\Filament\Resources\PagesSite\PageSiteResource;
use App\Models\Article;
use App\Models\Candidature;
use App\Models\Demande;
use App\Models\OffreEmploi;
use App\Models\PageSite;
use App\Models\Produit;
use App\Support\SyntheseBackOffice as S;
use Filament\Widgets\Widget;

/**
 * Quatre chiffres clés en cartes (selon les droits) : demandes à traiter (courbe des 14 derniers jours, retard
 * signalé), demandes du mois (tendance par rapport au mois précédent à jour égal), candidatures à étudier, contenus
 * en ligne. Remplace le widget Indicateurs (13/12/2026).
 */
class ChiffresCles extends Widget
{
    protected string $view = 'filament.widgets.chiffres-cles';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        $u = auth()->user();

        return $u && ($u->can('viewAny', Demande::class) || $u->can('viewAny', Candidature::class) || $u->can('viewAny', PageSite::class));
    }

    protected function getViewData(): array
    {
        $u = auth()->user();
        $cartes = [];

        if ($u->can('viewAny', Demande::class)) {
            $retard = S::demandesEnRetard();
            $cartes[] = [
                'libelle' => 'Demandes à traiter', 'valeur' => S::demandesATraiter(), 'unite' => null,
                'icone' => 'heroicon-o-inbox-arrow-down', 'picto' => 'appeler', 'alerte' => $retard > 0,
                'detail' => $retard ? $retard.' en attente depuis plus de '.S::joursRetard().' jours' : 'Aucune en attente depuis plus de '.S::joursRetard().' jours',
                'courbe' => self::courbe(S::demandesParJour(14)), 'tendance' => null,
                'url' => DemandeResource::getUrl('index', ['tableFilters' => ['statut' => ['values' => [StatutDemande::Recue->value]]]]),
            ];
            $mois = S::demandesDuMois();
            $cartes[] = [
                'libelle' => 'Demandes ce mois-ci', 'valeur' => $mois['mois'], 'unite' => null,
                'icone' => 'heroicon-o-chart-bar', 'picto' => 'echeancier', 'alerte' => false,
                'detail' => 'dont '.$mois['credit'].' crédit'.($mois['credit'] > 1 ? 's' : '').' · '.$mois['compte'].' ouverture'.($mois['compte'] > 1 ? 's' : '').' de compte',
                'courbe' => null, 'tendance' => self::tendance($mois['mois'], $mois['precedent']),
                'url' => DemandeResource::getUrl('index'),
            ];
        }
        if ($u->can('viewAny', Candidature::class)) {
            $ouvertes = OffreEmploi::query()->ouvertes()->count();
            $cartes[] = [
                'libelle' => 'Candidatures à étudier', 'valeur' => S::candidaturesAEtudier(), 'unite' => null,
                'icone' => 'heroicon-o-identification', 'picto' => 'contrat', 'alerte' => false,
                'detail' => $ouvertes ? $ouvertes.' offre'.($ouvertes > 1 ? 's' : '').' d’emploi ouverte'.($ouvertes > 1 ? 's' : '') : 'Aucune offre d’emploi ouverte',
                'courbe' => null, 'tendance' => null,
                'url' => CandidatureResource::getUrl('index', ['tableFilters' => ['statut' => ['values' => [StatutCandidature::Recue->value]]]]),
            ];
        }
        if ($u->can('viewAny', PageSite::class)) {
            $cartes[] = [
                'libelle' => 'Contenus en ligne', 'valeur' => PageSite::query()->publiees()->count(), 'unite' => 'pages',
                'icone' => 'heroicon-o-globe-alt', 'picto' => 'boutique', 'alerte' => false,
                'detail' => Produit::query()->publies()->count().' fiches produits · '.Article::query()->visibles()->count().' actualités',
                'courbe' => null, 'tendance' => null,
                'url' => PageSiteResource::getUrl('index'),
            ];
        }

        return ['cartes' => $cartes];
    }

    /** Points d'une petite courbe SVG (viewBox 0 0 100 30) : ligne et surface. */
    public static function courbe(array $valeurs): ?array
    {
        if (count($valeurs) < 2) {
            return null;
        }
        $max = max(1, max($valeurs));
        $pas = 100 / (count($valeurs) - 1);
        $points = collect($valeurs)->map(fn ($v, $i) => round($i * $pas, 2).','.round(27 - ($v / $max) * 24, 2))->implode(' ');

        return ['ligne' => $points, 'surface' => '0,30 '.$points.' 100,30'];
    }

    /** Tendance d'un chiffre par rapport à la période précédente : [sens hausse|baisse|stable, libellé] ; null sans base de comparaison. */
    public static function tendance(int $actuel, int $precedent): ?array
    {
        if ($precedent === 0) {
            return null; // pas de comparaison possible
        }
        $ecart = (int) round(($actuel - $precedent) / $precedent * 100);

        return [$ecart > 0 ? 'hausse' : ($ecart < 0 ? 'baisse' : 'stable'), ($ecart > 0 ? '+' : '').$ecart.' %'];
    }
}
