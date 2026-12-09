<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Étape 4a : pages du site construites avec l'éditeur visuel (GrapesJS) et médiathèque.
 * Une page = une adresse ; textes, brouillon (projet de l'éditeur, HTML, CSS) et version en ligne traduits (json fr/en).
 * Chaque publication garde une version restaurable. Corbeille de 30 jours (comme WordPress).
 * Médiathèque : images déposées (fichier de la médiathèque, versions WebP) ou photos d'origine du site (origine =
 * chemin dans public/images, sans copie).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages_site', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('titre');
            $table->json('meta_description')->nullable();
            // Version en ligne (HTML et CSS nettoyés)
            $table->json('html')->nullable();
            $table->json('css')->nullable();
            // Brouillon de l'éditeur
            $table->json('brouillon_html')->nullable();
            $table->json('brouillon_css')->nullable();
            $table->json('brouillon_projet')->nullable();
            $table->boolean('publie')->default(false);
            $table->dateTime('publie_le')->nullable();      // date future = mise en ligne programmée
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('pages_site_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_site_id')->constrained('pages_site')->cascadeOnDelete();
            $table->string('langue', 5);
            $table->longText('html')->nullable();
            $table->longText('css')->nullable();
            $table->json('projet')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index(['page_site_id', 'langue', 'created_at']);
        });

        Schema::create('images_site', function (Blueprint $table) {
            $table->id();
            $table->string('origine')->nullable()->unique();  // images/… de public/images (photo d'origine du site)
            $table->json('description')->nullable();         // texte alternatif
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages_site_versions');
        Schema::dropIfExists('pages_site');
        Schema::dropIfExists('images_site');
    }
};
