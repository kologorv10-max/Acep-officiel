<?php

namespace Database\Seeders;

use App\Support\ContenusEditeur;
use Illuminate\Database\Seeder;

/** Actualités et fiches produits passées dans l'éditeur visuel (rejouable : un élément déjà passé n'est pas touché). */
class ContenusEditeurSeeder extends Seeder
{
    public function run(): void
    {
        ContenusEditeur::convertirTout();
    }
}
