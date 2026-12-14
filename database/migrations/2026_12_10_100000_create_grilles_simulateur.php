<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Grilles des simulateurs (étape 6a) : taux du simulateur de crédit et formules d'épargne, versionnés par date d'effet
 * (Réglages › Grilles des simulateurs). La grille appliquée est la plus récente dont la date d'effet est passée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grilles_simulateur', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index();
            $table->date('date_effet');
            $table->boolean('officielle')->default(false);
            $table->json('parametres');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['type', 'date_effet']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grilles_simulateur');
    }
};
