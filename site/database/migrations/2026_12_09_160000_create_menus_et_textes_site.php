<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Apparence › Menus (un menu par emplacement de l'en-tête et du pied de page) et Réglages › Textes du site (textes fixes
 * du code modifiés au back office : clé = texte français d'origine, empreinte sha1 unique).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('emplacement', 30)->unique();
            $table->json('titre')->nullable();
            $table->json('elements')->nullable();
            $table->timestamps();
        });

        Schema::create('textes_site', function (Blueprint $table) {
            $table->id();
            $table->char('empreinte', 40)->unique();
            $table->text('cle');
            $table->text('fr')->nullable();
            $table->text('en')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('textes_site');
        Schema::dropIfExists('menus');
    }
};
