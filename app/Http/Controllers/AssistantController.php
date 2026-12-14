<?php

namespace App\Http\Controllers;

use App\Support\Assistant;
use App\Support\Langues;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Assistant du site (bulle en bas à droite) : réponse tirée de la FAQ, puis avis du visiteur. Réponses JSON. */
class AssistantController extends Controller
{
    public function question(Request $requete): JsonResponse
    {
        $donnees = $requete->validate([
            'question' => ['required', 'string', 'min:2', 'max:500'],
            'page' => ['nullable', 'string', 'max:500'],
        ]);
        // Chemin seulement (jamais le domaine ni la requête : ils pourraient contenir des données)
        $page = isset($donnees['page']) ? (parse_url($donnees['page'], PHP_URL_PATH) ?: null) : null;

        return response()->json(Assistant::repondre($donnees['question'], Langues::courante(), $page));
    }

    public function avis(Request $requete): JsonResponse
    {
        $donnees = $requete->validate([
            'jeton' => ['required', 'uuid'],
            'utile' => ['required', 'boolean'],
        ]);

        return response()->json(['ok' => Assistant::noterAvis($donnees['jeton'], (bool) $donnees['utile'])]);
    }
}
