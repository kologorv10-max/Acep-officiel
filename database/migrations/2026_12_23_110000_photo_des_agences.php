<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Photo de l'agence (médiathèque), affichée sur sa fiche sous la carte de l'accueil ; sans photo, la fiche s'affiche sans image. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agences', function (Blueprint $table) {
            $table->foreignId('image_id')->nullable()->after('quartier')->constrained('images_site')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('agences', function (Blueprint $table) {
            $table->dropConstrainedForeignId('image_id');
        });
    }
};
