<?php

use Database\Seeders\RedirectionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Adresses souvent tapées (/credits, /contactez-nous…) : règles de départ ajoutées à une base existante, sans toucher aux autres. */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('redirections')->exists()) {
            (new RedirectionSeeder)->run();
        }
    }

    public function down(): void {}
};
