<?php

namespace App\Support;

use App\Enums\TypeDemande;
use App\Models\Candidature;
use App\Models\Demande;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Exercice des droits des personnes (RGPD, loi burkinabè 001-2021) : recherche de tous les dossiers d'une personne
 * par e-mail et/ou téléphone (8 derniers chiffres, comme le suivi public), export (droit d'accès) et effacement.
 * Les signalements (réclamations) ne sont pas effacés : leur durée de conservation relève de la réglementation.
 * Le simulateur et le chatbot ne gardent aucune donnée nominative : rien à rechercher.
 */
class DonneesPersonnelles
{
    public const RESPONSABLE = 'ACEP Burkina';

    /** Libellés des catégories de résultats, dans l'ordre d'affichage. */
    public const LIBELLES = [
        'demandes' => 'Demandes et contacts',
        'candidatures' => 'Candidatures',
        'signalements' => 'Signalements (conservés)',
    ];

    /** Dossiers effaçables par cet outil (les signalements sont seulement exportés). */
    public const EFFACABLES = ['demandes', 'candidatures'];

    /** @return array{demandes: Collection, candidatures: Collection, signalements: Collection} */
    public static function rechercher(?string $email, ?string $telephone): array
    {
        $email = trim((string) $email) !== '' ? mb_strtolower(trim($email)) : null;
        $chiffres = substr(preg_replace('/\D/', '', (string) $telephone), -8);
        $chiffres = strlen($chiffres) === 8 ? $chiffres : null;

        $chercher = function (Builder $requete) use ($email, $chiffres): Collection {
            if (! $email && ! $chiffres) {
                return new Collection;
            }

            return $requete
                ->where(function (Builder $q) use ($email, $chiffres) {
                    if ($email) {
                        $q->orWhereRaw('LOWER(email) = ?', [$email]);
                    }
                    if ($chiffres) {
                        // Préfiltre sur les 4 derniers chiffres, séparateurs usuels retirés (« 70 12 34 56 »)
                        $q->orWhereRaw("REPLACE(REPLACE(REPLACE(telephone, ' ', ''), '.', ''), '-', '') LIKE ?", ['%'.substr($chiffres, -4)]);
                    }
                })
                ->orderBy('created_at')
                ->get()
                // Le téléphone est saisi librement (+226, espaces) : comparaison sur les 8 derniers chiffres
                ->filter(fn (Model $m) => ($email && mb_strtolower((string) $m->email) === $email)
                    || ($chiffres && substr(preg_replace('/\D/', '', (string) $m->telephone), -8) === $chiffres))
                ->values();
        };

        $demandes = $chercher(Demande::query());

        return [
            'demandes' => $demandes->reject(fn (Demande $d) => $d->type === TypeDemande::Signalement)->values(),
            'candidatures' => $chercher(Candidature::query()),
            'signalements' => $demandes->filter(fn (Demande $d) => $d->type === TypeDemande::Signalement)->values(),
        ];
    }

    public static function nombre(array $resultats): int
    {
        return collect($resultats)->sum(fn (Collection $c) => $c->count());
    }

    /** Copie lisible de toutes les données trouvées (droit d'accès), avec la liste des pièces jointes. */
    public static function exporter(array $resultats): array
    {
        $donnees = function (Model $m): array {
            $ligne = collect($m->attributesToArray())->except(['note_interne', 'responsable_id'])->all();
            $ligne['pieces_jointes'] = $m->media->pluck('file_name')->all();
            if ($m instanceof Demande) {
                // Seules les étapes montrées au client : les commentaires internes ne sont pas des données de la personne
                $ligne['historique'] = $m->evenements()->where('visible_client', true)->get(['statut', 'commentaire', 'created_at'])->toArray();
            }

            return $ligne;
        };

        $export = collect($resultats)->map(fn (Collection $c) => $c->map($donnees)->all())->all();
        self::tracer('export', $resultats);

        return ['exporte_le' => now()->toIso8601String(), 'responsable' => self::RESPONSABLE] + $export;
    }

    /**
     * Efface les dossiers effaçables (pièces jointes, historique et entrées du journal comprises).
     *
     * @return array{effaces: int, conserves: int} conserves = signalements gardés
     */
    public static function effacer(array $resultats): array
    {
        $effaces = 0;
        DB::transaction(function () use ($resultats, &$effaces) {
            foreach (self::EFFACABLES as $type) {
                foreach ($resultats[$type] as $modele) {
                    $modele->delete();
                    $effaces++;
                }
            }
        });
        self::tracer('effacement', $resultats);

        return ['effaces' => $effaces, 'conserves' => $resultats['signalements']->count()];
    }

    /** Trace l'opération (qui, quand, combien) sans recopier l'identité de la personne. */
    private static function tracer(string $operation, array $resultats): void
    {
        activity('donnees-personnelles')
            ->event($operation)
            ->withProperties(collect($resultats)->map->count()->all())
            ->log($operation === 'export' ? 'Export des données d\'une personne' : 'Effacement des données d\'une personne');
    }
}
