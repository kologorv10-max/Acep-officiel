<?php

use App\Models\ImageSite;
use Database\Seeders\PhotosSiteSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Médiathèque complétée : les photos des sous-dossiers maquette/ et photos/ posées
 * dans les gabarits (cartes, visages, rubriques, témoignages, équipes) y entrent
 * comme photos d'origine du site, sans copie de fichier, avec leur description
 * française et anglaise. Une photo déjà présente n'est pas touchée. Rejouable ;
 * sans effet sur une base vide (PhotosSiteSeeder les ajoute à l'installation).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! ImageSite::query()->exists()) {
            return;
        }

        (new PhotosSiteSeeder)->photosDesSousDossiers();
    }

    public function down(): void
    {
        // Les photos restent dans la médiathèque (elles ont pu être utilisées depuis).
    }
};
