<?php

namespace App\Console\Commands;

use App\Support\ImagesAdaptees;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/** Versions réduites (WebP) des images de public/images et index de leurs dimensions : voir App\Support\ImagesAdaptees. */
class VignettesImages extends Command
{
    protected $signature = 'images:vignettes';

    protected $description = 'Produit les versions réduites des images du site (public/images/vignettes)';

    public function handle(): int
    {
        $index = [];
        $creees = 0;
        foreach (File::allFiles(public_path('images')) as $fichier) {
            $chemin = 'images/'.str_replace('\\', '/', $fichier->getRelativePathname());
            if (str_starts_with($chemin, ImagesAdaptees::VIGNETTES.'/') || ! in_array(strtolower($fichier->getExtension()), ['webp', 'jpg', 'jpeg', 'png'], true)) {
                continue;
            }
            $taille = @getimagesize($fichier->getPathname());
            if (! $taille) {
                $this->warn('Illisible : '.$chemin);

                continue;
            }
            [$l, $h] = $taille;
            $largeurs = [];
            foreach (ImagesAdaptees::LARGEURS as $w) {
                if ($w * 1.25 > $l) {
                    break; // réduction trop faible pour être utile
                }
                $cible = public_path(ImagesAdaptees::vignette($chemin, $w));
                if (! is_file($cible) || filemtime($cible) < $fichier->getMTime()) {
                    File::ensureDirectoryExists(dirname($cible));
                    $source = imagecreatefromstring($fichier->getContents());
                    $reduite = imagecreatetruecolor($w, $hw = max(1, (int) round($h * $w / $l)));
                    imagealphablending($reduite, false);
                    imagesavealpha($reduite, true);
                    imagecopyresampled($reduite, $source, 0, 0, 0, 0, $w, $hw, $l, $h);
                    imagewebp($reduite, $cible, 82);
                    $creees++;
                }
                // Une version plus lourde que l'original ne sert à rien
                if (filesize($cible) < $fichier->getSize()) {
                    $largeurs[] = $w;
                } else {
                    File::delete($cible);
                }
            }
            // Empreinte du contenu : ajoutée aux adresses (?v=…) pour qu'une photo remplacée sous le même nom soit rechargée
            $index[$chemin] = [$l, $h, $largeurs, substr(md5_file($fichier->getPathname()), 0, 8)];
        }
        ksort($index);
        File::put(public_path(ImagesAdaptees::VIGNETTES.'/index.json'), json_encode($index, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
        $this->info(count($index).' images, '.$creees.' versions réduites produites.');

        return self::SUCCESS;
    }
}
