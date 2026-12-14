<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agences et questions fréquentes. Textes publics en colonnes json (traductions spatie/laravel-translatable : français
 * maintenant, anglais à l'étape de la version anglaise) ; identifiants, villes, téléphones et GPS non traduits.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agences', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('nom');
            $table->string('ville');
            $table->json('quartier');
            $table->string('telephone')->nullable();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->boolean('gps_verifie')->default(false);
            $table->boolean('est_siege')->default(false);
            $table->boolean('publie')->default(true);
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();
        });

        Schema::create('faq_questions', function (Blueprint $table) {
            $table->id();
            $table->string('theme');
            $table->string('icone')->default('help-circle');
            $table->json('question');
            $table->json('reponse');
            $table->boolean('accueil')->default(false);
            $table->boolean('publie')->default(true);
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faq_questions');
        Schema::dropIfExists('agences');
    }
};
