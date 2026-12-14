<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Éditeur au niveau d'Elementor, groupe P2 lot d :
 * - versions des pages, des actualités et des fiches : « publication » (comme avant) ou « brouillon » (point daté à chaque « Enregistrer ») ;
 * - sections modèles : genre « section » (comme avant) ou « page » (modèle de page entière).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages_site_versions', function (Blueprint $table) {
            $table->string('type', 20)->default('publication')->after('langue');
        });
        Schema::table('versions_contenus', function (Blueprint $table) {
            $table->string('type', 20)->default('publication')->after('langue');
        });
        Schema::table('sections_modeles', function (Blueprint $table) {
            $table->string('genre', 20)->default('section')->after('nom');
        });
    }

    public function down(): void
    {
        Schema::table('pages_site_versions', fn (Blueprint $table) => $table->dropColumn('type'));
        Schema::table('versions_contenus', fn (Blueprint $table) => $table->dropColumn('type'));
        Schema::table('sections_modeles', fn (Blueprint $table) => $table->dropColumn('genre'));
    }
};
