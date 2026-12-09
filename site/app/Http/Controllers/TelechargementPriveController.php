<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Fichiers privés déposés par le public (pièces jointes, CV), téléchargeables uniquement depuis le back office
 * par un utilisateur autorisé à consulter le dossier auquel ils appartiennent.
 */
class TelechargementPriveController extends Controller
{
    public function __invoke(Media $media): BinaryFileResponse
    {
        abort_unless($media->disk === 'local' && $media->model, 404);
        Gate::authorize('view', $media->model);

        return response()->download($media->getPath(), $media->file_name);
    }
}
