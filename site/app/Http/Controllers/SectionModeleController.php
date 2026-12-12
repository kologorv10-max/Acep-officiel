<?php

namespace App\Http\Controllers;

use App\Models\SectionModele;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Enregistrement d'une section de page comme section modèle, depuis l'éditeur visuel (route JSON). */
class SectionModeleController extends Controller
{
    public function enregistrer(Request $requete): JsonResponse
    {
        abort_unless($requete->user()?->can('create', SectionModele::class), 403);
        $donnees = $requete->validate([
            'nom' => ['required', 'string', 'max:80'],
            'genre' => ['sometimes', 'in:section,page'],
            'html' => ['required', 'string', 'max:2000000'],
            'css' => ['nullable', 'string', 'max:500000'],
            'partage' => ['sometimes', 'boolean'],
        ], ['nom.required' => 'Donnez un nom au modèle.', 'html.required' => 'La page est vide : rien à enregistrer.']);

        $section = SectionModele::create($donnees + ['genre' => 'section', 'user_id' => $requete->user()->id]);

        return response()->json([
            'message' => match (true) {
                $section->genre === 'page' => 'Modèle de page « '.$section->nom.' » enregistré : bouton « Modèles », onglet « Mes modèles ».',
                $section->partage => 'Section partagée « '.$section->nom.' » enregistrée : elle est dans les blocs, rubrique « Mes sections modèles ». La modifier une fois la modifiera sur toutes les pages qui l’utilisent.',
                default => 'Section modèle « '.$section->nom.' » enregistrée : elle est dans les blocs, rubrique « Mes sections modèles ».',
            },
            'bloc' => $section->pourEditeur(),
        ]);
    }

    /** Contenu d'une section modèle modifié dans son éditeur (EditeurSection) : en ligne aussitôt si elle est partagée. */
    public function contenu(Request $requete, SectionModele $section): JsonResponse
    {
        abort_unless($requete->user()?->can('update', $section), 403);
        $donnees = $requete->validate([
            'html' => ['present', 'nullable', 'string', 'max:2000000'],
            'css' => ['present', 'nullable', 'string', 'max:500000'],
        ]);
        // Une section partagée ne se pose pas dans elle-même
        $html = (string) preg_replace('/<div\b[^>]*\bdata-section="'.$section->id.'"[^>]*>\s*<\/div>/', '', (string) $donnees['html']);
        if (trim(strip_tags($html, '<img><iframe><div>')) === '' && ! str_contains($html, 'data-acep-bloc')) {
            return response()->json(['message' => 'La section est vide : ajoutez au moins un bloc.', 'errors' => ['html' => ['La section est vide : ajoutez au moins un bloc.']]], 422);
        }
        $section->update(['html' => $html, 'css' => (string) $donnees['css']]);
        $pages = $section->partage ? count($section->utilisations()) : 0;

        return response()->json([
            'message' => $section->partage
                ? 'Section partagée enregistrée : '.match (true) { $pages > 1 => 'les '.$pages.' contenus qui l’utilisent sont à jour.', $pages === 1 => 'le contenu qui l’utilise est à jour.', default => 'aucune page ne l’utilise encore.' }
                : 'Section modèle enregistrée : les prochaines copies posées dans les pages reprendront cette version.',
        ]);
    }
}
