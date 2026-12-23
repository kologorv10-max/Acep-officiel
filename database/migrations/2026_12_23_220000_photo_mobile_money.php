<?php

use App\Models\ImageSite;
use App\Models\Produit;
use Illuminate\Database\Migrations\Migration;

/**
 * Mobile Money : la photo (fichier remplacé sur place) montre désormais un client
 * qui sourit en regardant son téléphone au lieu d'une cliente au pouce levé
 * (sans téléphone) ; texte alternatif de la fiche et de l'image de la médiathèque mis à
 * jour s'il n'a pas été changé au back office. Rejouable ; sans effet sur une
 * base vide.
 */
return new class extends Migration
{
    public const TEXTES = [
        'fr' => ['Une cliente souriante, pouce levé', 'Un client qui sourit en regardant son téléphone'],
        'en' => ['A smiling customer giving a thumbs up', 'A customer smiling at his phone'],
    ];

    public function up(): void
    {
        $produit = Produit::withTrashed()->where('slug', 'mobile-money')->first();

        if ($produit) {
            $this->remplacer($produit, 'image_alt');
        }

        foreach (ImageSite::where('origine', 'images/photos/mobile-money.webp')->get() as $image) {
            $this->remplacer($image, 'description');
        }
    }

    private function remplacer($modele, string $champ): void
    {
        $modifie = false;

        foreach (self::TEXTES as $langue => [$ancien, $nouveau]) {
            if ($modele->getTranslation($champ, $langue, false) === $ancien) {
                $modele->setTranslation($champ, $langue, $nouveau);
                $modifie = true;
            }
        }

        if ($modifie) {
            $modele->saveQuietly();
        }
    }

    public function down(): void
    {
        // Ancien texte non rétabli.
    }
};
