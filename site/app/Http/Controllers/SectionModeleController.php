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
        ], ['nom.required' => 'Donnez un nom au modèle.', 'html.required' => 'La page est vide : rien à enregistrer.']);

        $section = SectionModele::create($donnees + ['genre' => 'section', 'user_id' => $requete->user()->id]);

        return response()->json([
            'message' => $section->genre === 'page'
                ? 'Modèle de page « '.$section->nom.' » enregistré : bouton « Modèles », onglet « Mes modèles ».'
                : 'Section modèle « '.$section->nom.' » enregistrée : elle est dans les blocs, rubrique « Mes sections modèles ».',
            'bloc' => $section->pourEditeur(),
        ]);
    }
}
