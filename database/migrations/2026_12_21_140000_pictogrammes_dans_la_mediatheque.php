<?php

use Database\Seeders\PhotosSiteSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Les 27 pictogrammes illustrés du site dans la médiathèque (sans copie), pour l'éditeur ; rejouable, sans effet sur une base vide. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('images_site') && DB::table('images_site')->whereNotNull('origine')->exists()) {
            (new PhotosSiteSeeder)->pictogrammes();
        }
    }

    public function down(): void {}
};
