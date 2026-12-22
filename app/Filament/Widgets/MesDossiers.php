<?php

namespace App\Filament\Widgets;

use App\Enums\StatutCandidature;
use App\Enums\StatutDemande;
use App\Filament\Resources\Candidatures\CandidatureResource;
use App\Filament\Resources\Demandes\DemandeResource;
use App\Models\Candidature;
use App\Models\Demande;
use Filament\Widgets\Widget;

/**
 * « Mes dossiers » (22/12/2026) : demandes et candidatures en cours attribuées à la personne connectée, les plus
 * anciennes d'abord (6 au plus), avec un lien vers chaque dossier et vers « Mes dossiers » des listes. Masqué quand
 * aucun dossier en cours ne lui est attribué : le tableau de bord reste léger pour les autres.
 */
class MesDossiers extends Widget
{
    public const NOMBRE = 6;

    protected string $view = 'filament.widgets.mes-dossiers';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 3;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return self::total() > 0;
    }

    /** @return array{demandes: int, candidatures: int} dossiers en cours attribués à la personne connectée */
    public static function nombres(): array
    {
        return once(function () {
            $u = auth()->user();
            if (! $u) {
                return ['demandes' => 0, 'candidatures' => 0];
            }

            return [
                'demandes' => $u->can('viewAny', Demande::class) ? self::demandes()->count() : 0,
                'candidatures' => $u->can('viewAny', Candidature::class) ? self::candidatures()->count() : 0,
            ];
        });
    }

    public static function total(): int
    {
        return array_sum(self::nombres());
    }

    private static function demandes()
    {
        return Demande::query()->where('responsable_id', auth()->id())
            ->whereNotIn('statut', [StatutDemande::Finalisee->value, StatutDemande::SansSuite->value]);
    }

    private static function candidatures()
    {
        return Candidature::query()->where('responsable_id', auth()->id())
            ->whereNotIn('statut', [StatutCandidature::Retenue->value, StatutCandidature::NonRetenue->value]);
    }

    protected function getViewData(): array
    {
        $n = self::nombres();
        $lignes = collect();
        if ($n['demandes']) {
            $lignes = $lignes->concat(self::demandes()->oldest('updated_at')->limit(self::NOMBRE)->get()->map(fn (Demande $d) => [
                'numero' => $d->numero, 'nature' => $d->type->getLabel(), 'etat' => $d->libelleStatut(), 'depuis' => $d->updated_at,
                'url' => DemandeResource::getUrl('view', ['record' => $d]),
            ]));
        }
        if ($n['candidatures']) {
            $lignes = $lignes->concat(self::candidatures()->with('offre')->oldest('updated_at')->limit(self::NOMBRE)->get()->map(fn (Candidature $c) => [
                'numero' => $c->numero, 'nature' => 'Candidature · '.$c->poste(), 'etat' => $c->statut->getLabel(), 'depuis' => $c->updated_at,
                'url' => CandidatureResource::getUrl('view', ['record' => $c]),
            ]));
        }
        $filtre = ['tableFilters' => ['dossiers' => ['value' => 'miens']]];

        return [
            'lignes' => $lignes->sortBy('depuis')->take(self::NOMBRE)->values(),
            'nombres' => $n,
            'total' => self::total(),
            'listes' => array_filter([
                'demandes' => $n['demandes'] ? DemandeResource::getUrl('index', $filtre) : null,
                'candidatures' => $n['candidatures'] ? CandidatureResource::getUrl('index', $filtre) : null,
            ]),
        ];
    }
}
