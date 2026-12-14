<?php

namespace App\Support;

use App\Rules\Turnstile;

/**
 * Formulaires du site (étape 5) dans les gabarits : attributs d'envoi, protections, et retour sans JavaScript (numéro
 * de dossier ou erreurs du formulaire envoyé, retrouvé par son identifiant dans la page, champ caché « _formulaire »).
 */
class Formulaires
{
    /** Identifiant du formulaire => route d'envoi */
    public const ROUTES = [
        'cb-drawer' => 'formulaires.rappel',
        'cb-inline' => 'formulaires.rappel',
        'dca' => 'formulaires.credit',
        'doa' => 'formulaires.compte',
        'ct' => 'formulaires.contact',
        'rec' => 'formulaires.signalement',
        'cand' => 'formulaires.candidature',
    ];

    /** Encadrés « Être rappelé » des simulateurs : un identifiant par simulateur de la page (srs-a, srs-b…). */
    public const PREFIXE_RAPPEL_SIMULATION = 'srs-';

    /** Identifiant suivant d'un encadré « Être rappelé » de simulateur, dans l'ordre de la page (retour sans JavaScript). */
    public static function idRappelSimulation(): string
    {
        // Compteur propre à la requête (attributs de la requête : remis à zéro à chaque page)
        $n = (int) request()->attributes->get('acep_rappels_simulation', 0) + 1;
        request()->attributes->set('acep_rappels_simulation', $n);

        // Lettres seulement : l'identifiant revient dans le champ _formulaire (lettres et tirets, FormulairePublicRequest)
        return self::PREFIXE_RAPPEL_SIMULATION.chr(96 + min($n, 26));
    }

    /** Route d'envoi d'un formulaire d'après son identifiant. */
    public static function route(string $id): string
    {
        return str_starts_with($id, self::PREFIXE_RAPPEL_SIMULATION) ? 'formulaires.rappel-simulation' : self::ROUTES[$id];
    }

    /** method, action, enctype ; « hidden » une fois envoyé (encadré de confirmation affiché à sa place). */
    public static function attributs(string $id): string
    {
        return 'method="post" action="'.e(route(self::route($id))).'" enctype="multipart/form-data"'.(self::envoi($id) ? ' hidden' : '');
    }

    /** Dépôt réussi sans JavaScript : ['numero' => …, 'le' => …] pour ce formulaire, sinon null. */
    public static function envoi(string $id): ?array
    {
        $envoi = session('formulaire_envoye');

        return is_array($envoi) && ($envoi['formulaire'] ?? null) === $id ? $envoi : null;
    }

    /** Erreurs de validation de ce formulaire (retour sans JavaScript). */
    public static function erreurs(string $id): array
    {
        $erreurs = session('errors');
        if (! $erreurs || old('_formulaire') !== $id) {
            return [];
        }

        return $erreurs->getBag('default')->all();
    }

    public static function turnstileActif(): bool
    {
        return filled(config('services.turnstile.site'));
    }

    public static function turnstileObligatoire(): bool
    {
        return Turnstile::active();
    }
}
