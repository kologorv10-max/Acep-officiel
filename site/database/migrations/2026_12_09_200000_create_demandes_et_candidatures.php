<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Formulaires du site (étape 5) : dossiers déposés en ligne (« Être rappelé », crédit, compte, contact, signalement),
 * leur historique (suivi par numéro), candidatures, et compteurs des numéros de dossier (CRE-2026-000001).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compteurs', function (Blueprint $table) {
            $table->string('prefixe', 10);
            $table->unsignedSmallInteger('annee');
            $table->unsignedInteger('valeur')->default(0);
            $table->primary(['prefixe', 'annee']);
        });

        Schema::create('demandes', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 30)->unique();
            $table->string('type', 20)->index();
            $table->string('statut', 20)->index();
            $table->string('prenom')->nullable();
            $table->string('nom');
            $table->string('telephone', 30);
            $table->string('email')->nullable();
            $table->foreignId('agence_id')->nullable()->constrained('agences')->nullOnDelete();
            $table->string('produit')->nullable();
            $table->unsignedBigInteger('montant')->nullable();
            $table->unsignedSmallInteger('duree_mois')->nullable();
            $table->text('message')->nullable();
            $table->json('donnees')->nullable();
            $table->string('page_origine')->nullable();
            $table->timestamp('consentement_le')->nullable();
            $table->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note_interne')->nullable();
            $table->timestamps();
        });

        Schema::create('demandes_evenements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_id')->constrained('demandes')->cascadeOnDelete();
            $table->string('statut', 20)->nullable();
            $table->text('commentaire')->nullable();
            $table->boolean('visible_client')->default(true);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('candidatures', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 30)->unique();
            $table->string('statut', 20)->index();
            $table->foreignId('offre_emploi_id')->nullable()->constrained('offres_emploi')->nullOnDelete();
            $table->string('prenom');
            $table->string('nom');
            $table->string('email');
            $table->string('telephone', 30);
            $table->string('ville')->nullable();
            $table->string('diplome')->nullable();
            $table->text('message')->nullable();
            $table->timestamp('consentement_le')->nullable();
            $table->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note_interne')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidatures');
        Schema::dropIfExists('demandes_evenements');
        Schema::dropIfExists('demandes');
        Schema::dropIfExists('compteurs');
    }
};
