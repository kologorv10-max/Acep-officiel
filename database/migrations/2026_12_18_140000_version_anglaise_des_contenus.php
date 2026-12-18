<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Version anglaise des contenus d'une base existante (étape 6c-2) : pages de l'éditeur, fiches, actualités, FAQ,
 * agences, offres, documents, conditions tarifaires, descriptions des images, d'après database/data/traductions/en.
 * Rejouable, sans effet sur une base vide ; l'anglais déjà écrit n'est pas touché. Un contenu dont un texte manque
 * au dictionnaire reste en français (bandeau « not yet available in English »).
 */
return new class extends Migration
{
    public function up(): void
    {
        Artisan::call('contenus:traduire');
    }

    public function down(): void
    {
        // Rien : la version anglaise se retire au besoin dans l'éditeur (onglet EN) ou les écrans du back office.
    }
};
