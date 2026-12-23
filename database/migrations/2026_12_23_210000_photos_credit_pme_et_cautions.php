<?php

use App\Models\ImageSite;
use App\Models\Produit;
use Illuminate\Database\Migrations\Migration;

/**
 * Crédit PME : la photo (fichiers remplacés sur place) montre désormais un
 * commerçant dans son magasin de téléphones au lieu d'une femme dans un bureau
 * d'ACEP ; texte alternatif de la fiche et de l'image de la médiathèque mis à
 * jour s'il n'a pas été changé au back office. Rejouable ; sans effet sur une
 * base vide.
 */
return new class extends Migration
{
    public const TEXTES = [
        'fr' => ['Une cheffe d’entreprise', 'Un commerçant dans son magasin de téléphones'],
        'en' => ['A businesswoman', 'A shopkeeper in his phone shop'],
    ];

    public function up(): void
    {
        $produit = Produit::withTrashed()->where('slug', 'credit-pme')->first();

        if ($produit) {
            $this->remplacer($produit, 'image_alt');
        }

        foreach (ImageSite::where('origine', 'images/photos/credit-pme.webp')->get() as $image) {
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
