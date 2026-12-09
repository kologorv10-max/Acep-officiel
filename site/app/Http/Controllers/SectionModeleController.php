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
            'html' => ['required', 'string', 'max:1000000'],
            'css' => ['nullable', 'string', 'max:300000'],
        ], ['nom.required' => 'Donnez un nom à la section modèle.']);

        $section = SectionModele::create($donnees + ['user_id' => $requete->user()->id]);

        return response()->json([
            'message' => 'Section modèle « '.$section->nom.' » enregistrée : elle est dans les blocs, rubrique « Mes sections modèles ».',
            'bloc' => $section->pourEditeur(),
        ]);
    }
}
