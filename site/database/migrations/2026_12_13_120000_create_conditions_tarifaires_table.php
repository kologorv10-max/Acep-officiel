<?php

use Database\Seeders\ConditionTarifaireSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Conditions tarifaires (écran Contenus › Conditions tarifaires ; bloc « Conditions tarifaires » des pages et des fiches,
 * page /conditions-tarifaires). Une ligne par condition du PDF signé du 06/01/2025, rangée dans un tableau
 * (App\Models\ConditionTarifaire::TABLEAUX). Base existante : lignes de départ importées (database/data/conditions-tarifaires.json).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conditions_tarifaires', function (Blueprint $table) {
            $table->id();
            $table->string('tableau', 40)->index();
            $table->string('cle', 60)->nullable()->unique();
            $table->json('libelle');
            $table->json('detail_1')->nullable();
            $table->json('detail_2')->nullable();
            $table->json('detail_3')->nullable();
            $table->json('valeur');
            $table->json('produits')->nullable();
            $table->boolean('publie')->default(true);
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();
        });

        if (Schema::hasTable('produits') && DB::table('produits')->exists()) {
            (new ConditionTarifaireSeeder)->run();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('conditions_tarifaires');
    }
};
