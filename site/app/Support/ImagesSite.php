<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/** Photos de public/images proposées dans les écrans (fichiers à plat ; la médiathèque viendra à l'étape 4). */
class ImagesSite
{
    public static function options(): array
    {
        return collect(File::files(public_path('images')))
            ->filter(fn ($f) => in_array(strtolower($f->getExtension()), ['webp', 'jpg', 'jpeg', 'png'], true))
            ->map->getFilename()->sort()->mapWithKeys(fn ($n) => [$n => $n])->all();
    }
}
