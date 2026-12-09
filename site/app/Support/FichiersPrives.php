<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Liens de téléchargement, dans le back office, des fichiers privés d'un dossier
 * (pièces jointes, CV), servis par TelechargementPriveController après contrôle des droits.
 */
class FichiersPrives
{
    /** @param  iterable<Media>  $medias */
    public static function liens(iterable $medias): ?HtmlString
    {
        $liens = collect($medias)->map(fn (Media $m) => '<a href="'.e(route('fichiers.prives', $m)).'" class="underline">'
            .e($m->file_name).'</a> ('.e($m->human_readable_size).')');

        return $liens->isEmpty() ? null : new HtmlString($liens->implode('<br>'));
    }
}
