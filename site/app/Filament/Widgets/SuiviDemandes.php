<?php

namespace App\Filament\Widgets;

use App\Enums\StatutDemande;
use App\Filament\Resources\Demandes\DemandeResource;
use App\Models\Demande;
use App\Support\SyntheseBackOffice as S;
use Filament\Widgets\Widget;

/** « Où en sont les demandes ? » : nombre de demandes à chaque étape du traitement, en barres (lien vers la liste filtrée). */
class SuiviDemandes extends Widget
{
    protected string $view = 'filament.widgets.suivi-demandes';

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 4];

    protected static ?int $sort = 4;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    /** Couleur de la barre de chaque étape. */
    private const COULEURS = [
        'recue' => '#F59E0B', 'en_cours' => '#4FC9C0', 'reponse' => '#3E9C8F', 'finalisee' => '#02564A', 'sans_suite' => '#B8C4C0',
    ];

    public static function canView(): bool
    {
        return auth()->user()?->can('viewAny', Demande::class) ?? false;
    }

    protected function getViewData(): array
    {
        $parStatut = S::demandesParStatut();
        $total = array_sum($parStatut);
        $etapes = collect(StatutDemande::cases())->map(fn (StatutDemande $s) => [
            'libelle' => $s->getLabel(),
            'nombre' => $n = (int) ($parStatut[$s->value] ?? 0),
            'part' => $total ? round($n / $total * 100) : 0,
            'couleur' => self::COULEURS[$s->value] ?? '#94A3B8',
            'url' => DemandeResource::getUrl('index', ['tableFilters' => ['statut' => ['values' => [$s->value]]]]),
        ])->all();

        return ['etapes' => $etapes, 'total' => $total, 'liste' => DemandeResource::getUrl('index')];
    }
}
