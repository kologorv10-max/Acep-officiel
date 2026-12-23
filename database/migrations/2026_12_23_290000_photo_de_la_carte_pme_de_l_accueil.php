<?php

use App\Models\ImageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Carte PME de l'accueil (téléphone) : la photo (fichier remplacé sur place) montre
 * désormais une commerçante dans son magasin d'ustensiles de cuisine au lieu de
 * l'équipe autour d'une table, déjà sur la carte Cautions voisine. Description de
 * la médiathèque mise à jour si elle n'a pas été changée au back office.
 * Rejouable ; sans effet sur une base vide.
 */
return new class extends Migration
{
    public const TEXTES = [
        'fr' => ['Une équipe d’entreprise réunie autour d’une table', 'Une commerçante dans son magasin d’ustensiles de cuisine'],
        'en' => ['A business team gathered around a table', 'A trader in her kitchenware shop'],
    ];

    public function up(): void
    {
        foreach (ImageSite::where('origine', 'images/maquette/offre-pme.webp')->get() as $image) {
            $modifiee = false;

            foreach (self::TEXTES as $langue => [$ancien, $nouveau]) {
                if ($image->getTranslation('description', $langue, false) === $ancien) {
                    $image->setTranslation('description', $langue, $nouveau);
                    $modifiee = true;
                }
            }

            if ($modifiee) {
                $image->saveQuietly();
            }
        }
    }

    public function down(): void
    {
        // Ancien texte non rétabli.
    }
};
