<?php

namespace Database\Seeders;

use App\Models\ImageSite;
use App\Support\Pictogrammes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Photos d'origine du site (public/images) dans la médiathèque, sans copie de fichier : l'éditeur visuel les propose.
 * Logos, signature et logos des partenaires exclus. Rejouable : une photo déjà présente n'est pas touchée (sa
 * description a pu être saisie au back office).
 */
class PhotosSiteSeeder extends Seeder
{
    /** Textes alternatifs déjà utilisés par les pages du site. */
    public const DESCRIPTIONS = [
        '2.acep-burkina-recrute-800.webp' => 'Affiche d’un recrutement d’ACEP Burkina',
        'acepbobo3-1550x700-800.webp' => 'Agence ACEP de Bobo-Dioulasso',
        'dedans_acep-1550x700.webp' => 'Espace d’accueil d’une agence ACEP',
        'photos-577-scaled.webp' => 'Célébration des 10 ans d’ACEP Burkina',
        'dg-ousseni-kirakoya-portrait.webp' => 'Oussèni KIRAKOYA, Directeur général d’ACEP Burkina',
    ];

    /** Fichiers qui ne sont pas des photos (logos, signature). */
    private const EXCLUS = '/^(logo|signature|partenaire)/i';

    public function run(): void
    {
        foreach (File::files(public_path('images')) as $fichier) {
            $nom = $fichier->getFilename();
            if (! in_array(strtolower($fichier->getExtension()), ['webp', 'jpg', 'jpeg', 'png'], true) || preg_match(self::EXCLUS, $nom)) {
                continue;
            }
            $image = ImageSite::firstOrNew(['origine' => 'images/'.$nom]);
            if (! $image->exists) {
                if (isset(self::DESCRIPTIONS[$nom])) {
                    $image->setTranslation('description', 'fr', self::DESCRIPTIONS[$nom]);
                }
                $image->save();
            }
        }
        $this->pictogrammes();
    }

    /** Pictogrammes illustrés (public/images/pictos) : « Pictogramme : … », onglet « Pictogrammes du site » de la médiathèque. */
    public function pictogrammes(): void
    {
        foreach (Pictogrammes::LISTE as $cle => $nom) {
            $image = ImageSite::firstOrNew(['origine' => Pictogrammes::chemin($cle)]);
            if (! $image->exists && is_file(public_path($image->origine))) {
                $image->setTranslation('description', 'fr', 'Pictogramme : '.$nom);
                $image->save();
            }
        }
    }
}
