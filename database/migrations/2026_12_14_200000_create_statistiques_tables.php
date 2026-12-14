<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Statistiques de fréquentation (14/12/2026, point 4 de l'analyse du back office, demande de l'utilisateur : « fait
 * les statistiques simples dans le back office ») : sans cookie, sans service extérieur, sans adresse IP conservée.
 * - statistiques_pages : pages vues par jour, chemin, langue, appareil et provenance (compteur) ;
 * - statistiques_empreintes : empreintes du jour (sha256 d'un sel aléatoire du jour, de l'IP et du navigateur) pour
 *   compter les visiteurs différents ; supprimées chaque nuit après comptage, le sel est oublié ;
 * - statistiques_jours : visiteurs différents par jour (comptés la nuit).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statistiques_pages', function (Blueprint $t) {
            $t->id();
            $t->date('jour');
            $t->string('chemin', 191);
            $t->string('langue', 2);
            $t->string('appareil', 12);
            $t->string('source', 60);
            $t->unsignedInteger('vues')->default(0);
            $t->unique(['jour', 'chemin', 'langue', 'appareil', 'source'], 'statistiques_pages_unique');
        });
        Schema::create('statistiques_empreintes', function (Blueprint $t) {
            $t->date('jour');
            $t->char('empreinte', 64);
            $t->primary(['jour', 'empreinte']);
        });
        Schema::create('statistiques_jours', function (Blueprint $t) {
            $t->date('jour')->primary();
            $t->unsignedInteger('visiteurs')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statistiques_jours');
        Schema::dropIfExists('statistiques_empreintes');
        Schema::dropIfExists('statistiques_pages');
    }
};
