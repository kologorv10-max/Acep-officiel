<?php

use App\Models\Agence;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Photo de la façade du siège (agence Zaca), demandée par l'utilisateur le 23/12/2026 : reliée à l'agence si aucune
 * photo n'a été choisie au back office. Rejouable ; sans effet sur une base vide (ContenusSeeder la pose alors).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('agences', 'image_id')) {
            return;
        }
        $zaca = Agence::where('slug', 'zaca')->whereNull('image_id')->first();
        if ($zaca) {
            Agence::lierPhotoDeDepart($zaca, 'photos/siege-zaca.webp');
        }
    }

    public function down(): void {}
};
