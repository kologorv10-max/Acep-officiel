<?php

namespace App\Support;

use App\Enums\StatutDemande;
use App\Enums\TypeDemande;
use App\Enums\TypeGrille;
use App\Models\GrilleSimulateur;

/**
 * Textes d'interface à traduire (étape 6c) : la clé est le texte français. Sources : chaînes passées à __() dans les
 * gabarits et les classes (TextesSite::occurrences), textes calculés (libellés des dossiers, menus et formules d'épargne de
 * départ), textes des scripts (resources/js/maquette/textes.json). Traductions anglaises : lang/en.json.
 * Un test (BilinguismeTest) échoue si une clé n'a pas de traduction.
 */
class ClesTraduction
{
    /** @return list<string> */
    public static function toutes(): array
    {
        return array_values(array_unique([
            ...array_keys(TextesSite::occurrences()),
            ...self::dynamiques(),
            ...self::scripts(),
        ]));
    }

    /** Textes passés à __() sous forme de variable : à déclarer ici pour qu'ils soient traduits. */
    public static function dynamiques(): array
    {
        $cles = [StatutDemande::SansSuite->getLabel(), \App\Rules\Turnstile::MESSAGE_ABSENT];
        // Classes hors du relevé des Textes du site (messages de l'anti-robot, limite d'envois)
        foreach (['app/Rules', 'app/Providers'] as $dossier) {
            foreach (\Illuminate\Support\Facades\File::allFiles(base_path($dossier)) as $fichier) {
                array_push($cles, ...TextesSite::extraire($fichier->getContents()));
            }
        }
        foreach (TypeDemande::cases() as $type) {
            array_push($cles, $type->getLabel(), ...$type->etapes());
        }
        // Menus de départ (database/data/menus.json) : libellés, descriptions, titres des colonnes
        $menus = json_decode((string) file_get_contents(database_path('data/menus.json')), true) ?: [];
        foreach ($menus as $menu) {
            if (! is_array($menu)) {
                continue;
            }
            if (filled($menu['titre']['fr'] ?? null)) {
                $cles[] = trim($menu['titre']['fr']);
            }
            $elements = $menu['elements']['fr'] ?? [];
            array_walk_recursive($elements, function ($valeur, $cle) use (&$cles) {
                if (in_array($cle, ['libelle', 'description'], true) && is_string($valeur) && trim($valeur) !== '') {
                    $cles[] = trim($valeur);
                }
            });
        }
        // Tableaux des conditions tarifaires (titres, colonnes), rubriques du bloc, catégories des actualités
        foreach (\App\Models\ConditionTarifaire::TABLEAUX as [$titre, $colonnes]) {
            array_push($cles, $titre, ...$colonnes);
        }
        foreach (\App\Models\ConditionTarifaire::RUBRIQUES as [$titre]) {
            $cles[] = $titre;
        }
        array_push($cles, ...array_values(\App\Models\Article::CATEGORIES));
        foreach (GrilleSimulateur::depart(TypeGrille::Epargne)['parametres']['formules'] as $formule) {
            $cles[] = $formule['nom'];
        }

        return $cles;
    }

    public static function scripts(): array
    {
        return json_decode((string) file_get_contents(resource_path('js/maquette/textes.json')), true) ?: [];
    }

    /** Clés sans traduction dans lang/{langue}.json. */
    public static function manquantes(string $langue = 'en'): array
    {
        $traductions = json_decode((string) @file_get_contents(lang_path($langue.'.json')), true) ?: [];

        return array_values(array_filter(self::toutes(), fn (string $cle) => ! array_key_exists($cle, $traductions)));
    }
}
