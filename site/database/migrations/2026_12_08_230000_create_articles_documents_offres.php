<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Étape 3c : actualités, documents à télécharger, offres d'emploi (textes traduits en json). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('categorie', 40)->index();       // Article::CATEGORIES
            $table->json('titre');
            $table->json('resume')->nullable();             // texte des cartes
            $table->json('chapo')->nullable();              // introduction de l'article
            $table->json('contenu')->nullable();            // HTML nettoyé à l'affichage
            $table->string('image')->nullable();             // fichier de public/images
            $table->json('image_alt')->nullable();
            $table->boolean('a_la_une')->default(false);
            $table->boolean('publie')->default(true);
            $table->dateTime('publie_le')->index();          // date future = publication programmée
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('categorie');                      // libellé affiché (« Fiche produit »…)
            $table->json('titre');
            $table->json('description')->nullable();
            $table->string('icone', 40)->default('file-text');
            $table->string('fichier')->nullable();          // chemin sur le disque privé « local »
            $table->string('nom_fichier')->nullable();      // nom proposé au téléchargement
            $table->unsignedBigInteger('taille')->nullable(); // octets
            $table->unsignedInteger('telechargements')->default(0);
            $table->boolean('publie')->default(true);
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();
        });

        Schema::create('offres_emploi', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('titre');
            $table->json('profil')->nullable();             // ligne sous le titre (diplôme, expérience)
            $table->json('description')->nullable();        // HTML : page détaillée si rempli
            $table->unsignedSmallInteger('nombre_postes')->default(1);
            $table->string('type_contrat', 20)->nullable();  // OffreEmploi::CONTRATS
            $table->json('lieu')->nullable();
            $table->date('publie_le');
            $table->date('date_limite')->nullable();        // offre close le lendemain
            $table->boolean('cloturee')->default(false);
            $table->boolean('publie')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offres_emploi');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('articles');
    }
};
