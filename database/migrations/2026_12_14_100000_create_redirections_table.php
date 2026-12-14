<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Redirections (§5.3 du cahier des charges) : anciennes adresses d'acep-bf.com et adresses
 * modifiées du site, vers leur nouvel équivalent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirections', function (Blueprint $table) {
            $table->id();
            // Chemin normalisé (minuscules, sans barre finale) ; « /prefixe/* » couvre tout ce qui commence par /prefixe/
            $table->string('source', 500)->unique();
            // Chemin du site (/produits/credit-tpe, ancre permise) ou adresse complète
            $table->string('destination', 500);
            $table->unsignedSmallInteger('code')->default(301);
            $table->boolean('actif')->default(true);
            $table->string('note', 255)->nullable();
            $table->unsignedInteger('visites')->default(0);
            $table->timestamp('derniere_visite_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirections');
    }
};
