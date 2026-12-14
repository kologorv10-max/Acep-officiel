<?php

namespace App\Support;

use App\Settings\ParametresSite;
use App\Enums\StatutCandidature;
use App\Enums\StatutDemande;
use App\Enums\TypeDemande;
use App\Models\Article;
use App\Models\Candidature;
use App\Models\Demande;
use App\Models\OffreEmploi;
use App\Models\PageSite;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Chiffres du tableau de bord du back office (13/12/2026), calculés une fois par requête (once()) : plusieurs blocs
 * s'en servent (bandeau d'accueil, chiffres clés, « À surveiller »). Les droits sont vérifiés par les blocs eux-mêmes.
 */
class SyntheseBackOffice
{
    /** Délai par défaut : une demande « reçue » (pas encore prise en charge) depuis plus de ce nombre de jours est signalée en retard. */
    public const JOURS_RETARD = 2;

    /** Délai appliqué : Réglages › Paramètres du site › Suivi des demandes (1 à 30 jours), sinon le délai par défaut. */
    public static function joursRetard(): int
    {
        return once(function () {
            try {
                $jours = (int) app(ParametresSite::class)->delai_retard_jours;
            } catch (\Throwable) {
                $jours = 0;
            }

            return $jours >= 1 ? min($jours, 30) : self::JOURS_RETARD;
        });
    }

    /** Une offre ouverte dont la date limite tombe dans ce nombre de jours est signalée. */
    public const JOURS_OFFRE = 10;

    /** Au-delà de ce nombre de jours sans nouvelle actualité, le tableau de bord le rappelle. */
    public const JOURS_ACTUALITE = 60;

    public static function demandesATraiter(): int
    {
        return once(fn () => Demande::where('statut', StatutDemande::Recue)->count());
    }

    public static function demandesEnRetard(): int
    {
        return once(fn () => Demande::where('statut', StatutDemande::Recue)
            ->where('created_at', '<', now()->subDays(self::joursRetard()))->count());
    }

    /** Nombre de demandes déposées par jour sur les $jours derniers jours (du plus ancien au plus récent). */
    public static function demandesParJour(int $jours = 14): array
    {
        $parJour = once(fn () => Demande::query()->where('created_at', '>=', today()->subDays(29))->get(['created_at', 'type']))
            ->filter(fn (Demande $d) => $d->created_at->gte(today()->subDays($jours - 1)))
            ->countBy(fn (Demande $d) => $d->created_at->toDateString());

        return collect(range($jours - 1, 0))->map(fn ($n) => $parJour[today()->subDays($n)->toDateString()] ?? 0)->all();
    }

    /** Demandes des 30 derniers jours, par jour et par nature : [nature => [nombres…]], et les libellés des jours. */
    public static function demandesParNature(int $jours = 30): array
    {
        $demandes = once(fn () => Demande::query()->where('created_at', '>=', today()->subDays(29))->get(['created_at', 'type']));
        $dates = collect(range($jours - 1, 0))->map(fn ($n) => today()->subDays($n));
        $series = [];
        foreach (TypeDemande::cases() as $type) {
            $compte = $demandes->where('type', $type)->countBy(fn (Demande $d) => $d->created_at->toDateString());
            $series[$type->value] = $dates->map(fn (Carbon $j) => $compte[$j->toDateString()] ?? 0)->all();
        }

        return ['jours' => $dates->map(fn (Carbon $j) => $j->locale('fr')->translatedFormat('j M'))->all(), 'series' => $series];
    }

    /** Demandes du mois en cours et de la même période du mois précédent (comparaison à jour égal). */
    public static function demandesDuMois(): array
    {
        return once(function () {
            $debut = now()->startOfMonth();
            $precedentDebut = $debut->copy()->subMonthNoOverflow();
            $precedentFin = $precedentDebut->copy()->addDays(now()->day - 1)->endOfDay()->min($debut->copy()->subSecond());

            return [
                'mois' => Demande::where('created_at', '>=', $debut)->count(),
                'precedent' => Demande::whereBetween('created_at', [$precedentDebut, $precedentFin])->count(),
                'credit' => Demande::where('created_at', '>=', $debut)->where('type', TypeDemande::Credit)->count(),
                'compte' => Demande::where('created_at', '>=', $debut)->where('type', TypeDemande::Compte)->count(),
            ];
        });
    }

    /** Nombre de demandes par état (toutes périodes). */
    public static function demandesParStatut(): array
    {
        return once(fn () => Demande::query()->selectRaw('statut, count(*) as n')->groupBy('statut')->pluck('n', 'statut')->all());
    }

    /** Questions de l'assistant à regarder (sans réponse ou jugées pas utiles, non traitées). */
    public static function questionsAssistantAVoir(): int
    {
        return once(fn () => \App\Models\QuestionAssistant::aTraiter()->count());
    }

    public static function candidaturesAEtudier(): int
    {
        return once(fn () => Candidature::where('statut', StatutCandidature::Recue)->count());
    }

    /**
     * Problème signalé par la surveillance du site (Administration › Surveillance) : noms des contrôles en échec du
     * dernier lot, ou, en production, contrôles qui ne tournent plus depuis une heure ; null si tout va bien ou si aucun
     * contrôle n'a encore tourné hors production.
     */
    public static function problemeSurveillance(): ?string
    {
        return once(function (): ?string {
            $derniers = app(\Spatie\Health\ResultStores\ResultStore::class)->latestResults();
            if (! $derniers) {
                return app()->isProduction() ? 'aucun contrôle lancé (tâches planifiées à vérifier)' : null;
            }
            $echecs = $derniers->storedCheckResults
                ->filter(fn ($r) => in_array($r->status, ['failed', 'crashed'], true))
                ->map(fn ($r) => $r->label ?: $r->name);
            if ($echecs->isNotEmpty()) {
                return $echecs->join(', ', ' et ').' en échec';
            }
            if (app()->isProduction() && $derniers->finishedAt < now()->subHour()) {
                return 'les contrôles ne tournent plus (tâches planifiées à vérifier)';
            }

            return null;
        });
    }

    /** Offres ouvertes dont la date limite approche (JOURS_OFFRE). */
    public static function offresQuiFerment(): Collection
    {
        return once(fn () => OffreEmploi::query()->ouvertes()->whereNotNull('date_limite')
            ->where('date_limite', '<=', today()->addDays(self::JOURS_OFFRE))->orderBy('date_limite')->get());
    }

    /** Pages de l'éditeur publiées dont le brouillon contient des modifications non publiées (français). */
    public static function pagesNonPubliees(): Collection
    {
        return once(fn () => PageSite::query()->where('publie', true)->get()
            ->filter(fn (PageSite $p) => $p->brouillonEnAttente('fr'))->values());
    }

    public static function derniereActualite(): ?Article
    {
        return once(fn () => Article::query()->visibles()->first());
    }
}
