<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sections partagées (« widgets globaux » d'Elementor, groupe P3-c de doc/AUDIT_EDITEUR.md) : une section modèle
 * partagée est posée dans les pages par un repère (data-acep-bloc="section") ; la modifier une fois la modifie partout.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sections_modeles', function (Blueprint $table) {
            $table->boolean('partage')->default(false)->after('genre');
        });
    }

    public function down(): void
    {
        Schema::table('sections_modeles', function (Blueprint $table) {
            $table->dropColumn('partage');
        });
    }
};
