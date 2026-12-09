<?php

namespace App\Http\Controllers;

use App\Models\ImageSite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Envoi d'images depuis l'éditeur visuel (bouton « Envoyer » de la bibliothèque) : elles entrent dans la médiathèque. */
class ImageSiteController extends Controller
{
    public function envoyer(Request $requete): JsonResponse
    {
        abort_unless($requete->user()?->can('create', ImageSite::class), 403);
        $requete->validate([
            'files' => ['required', 'array', 'max:10'],
            'files.*' => ['file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:6144'],
        ], [
            'files.*.mimetypes' => 'Seules les images JPEG, PNG ou WebP sont acceptées.',
            'files.*.max' => 'Une image ne doit pas dépasser 6 Mo.',
        ]);

        $images = collect($requete->file('files'))
            ->map(fn ($fichier) => ImageSite::depuisFichier($fichier)->pourEditeur())
            ->filter()->values();

        return response()->json(['data' => $images]);
    }
}
