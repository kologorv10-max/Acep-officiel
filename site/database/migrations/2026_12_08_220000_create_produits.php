<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fiches produits et services (/produits/{slug}) : textes et listes traduits en json, réglages non traduits. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produits', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('rubrique', 20)->index();          // credit, epargne, services
            $table->string('icone', 40);
            $table->json('nom');
            $table->json('nom_menu')->nullable();             // nom court des menus
            $table->json('accroche_menu')->nullable();        // ligne sous le nom dans le menu de l'en-tête
            $table->json('titre_seo')->nullable();            // vide = « Nom — ACEP Burkina »
            $table->json('description');                     // description pour les moteurs de recherche
            $table->json('sous_titre');
            $table->json('montant_prefixe')->nullable();      // « Dès », « Jusqu’à », « Taux »
            $table->json('montant')->nullable();
            $table->string('activite', 40)->nullable();       // présélection du formulaire « Être rappelé »
            $table->string('image');                         // fichier de public/images
            $table->json('image_alt')->nullable();
            $table->json('badge');
            $table->json('pour_qui');                         // {titre, icone, elements: [{icone, libelle}]}
            $table->json('pour_quoi');
            $table->json('chiffres')->nullable();             // [{etiquette, icone, valeur, unite, note, style, texte}]
            $table->json('conditions')->nullable();           // [{icone, libelle}]
            $table->boolean('pieces')->default(false);
            $table->string('simulateur', 20)->nullable();     // credit, epargne
            $table->unsignedBigInteger('montant_simulation')->nullable();
            $table->string('produit_epargne', 40)->nullable(); // formule présélectionnée du simulateur d'épargne
            $table->json('faq')->nullable();                  // [{icone, question, reponse}]
            $table->boolean('publie')->default(true);
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produits');
    }
};
