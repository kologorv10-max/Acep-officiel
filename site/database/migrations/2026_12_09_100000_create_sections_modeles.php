<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sections modèles de l'éditeur visuel (« Modèles » d'Elementor) : une section d'une page, enregistrée pour être
 * reprise dans d'autres pages. Une copie est posée à chaque fois (modifiable librement dans la page).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sections_modeles', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 80);
            $table->string('description', 200)->nullable();
            $table->longText('html');
            $table->longText('css')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sections_modeles');
    }
};
