<?php

use Database\Seeders\PartenaireSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Partenaires (14/12/2026, analyse du back office, point 5) : logos de l'accueil et de Qui sommes-nous, écrits en dur
 * jusqu'ici, gérés dans Contenus › Partenaires. Logo : fichier d'origine du site (logo = images/… sous public/) ou
 * logo déposé dans l'écran (logo = partenaires/… du disque public). Une base existante reçoit les 9 logos d'origine (seeder, table vide seulement).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partenaires', function (Blueprint $t) {
            $t->id();
            $t->string('nom', 120);
            $t->string('lien')->nullable();
            $t->string('logo')->nullable();
            $t->boolean('accueil')->default(true);
            $t->boolean('publie')->default(true);
            $t->unsignedInteger('ordre')->default(0);
            $t->timestamps();
        });

        (new PartenaireSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('partenaires');
    }
};
