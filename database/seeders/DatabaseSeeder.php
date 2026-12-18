<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Données de départ (rejouable). Le compte super administrateur local vient du .env (ADMIN_EMAIL, ADMIN_PASSWORD) :
     * jamais de mot de passe écrit dans le code. Un compte existant n'est pas modifié.
     */
    public function run(): void
    {
        $this->call([RoleSeeder::class, ContenusSeeder::class, ProduitSeeder::class, ConditionTarifaireSeeder::class, ActualitesDocumentsOffresSeeder::class, PhotosSiteSeeder::class, ContenusEditeurSeeder::class, TraductionContenusSeeder::class, MenuSeeder::class, GrilleSimulateurSeeder::class, RedirectionSeeder::class]);

        if (filled(env('ADMIN_EMAIL')) && filled(env('ADMIN_PASSWORD'))) {
            $admin = User::firstOrCreate(
                ['email' => env('ADMIN_EMAIL')],
                ['name' => 'Administrateur', 'password' => env('ADMIN_PASSWORD'), 'actif' => true],
            );
            $admin->assignRole('super_admin');
        }
    }
}
