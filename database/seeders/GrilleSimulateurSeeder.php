<?php

namespace Database\Seeders;

use App\Enums\TypeGrille;
use App\Models\GrilleSimulateur;
use Illuminate\Database\Seeder;

/** Grilles de départ des simulateurs (database/data/grilles.json), rejouable : ne touche pas un type qui a déjà une grille. */
class GrilleSimulateurSeeder extends Seeder
{
    public function run(): void
    {
        foreach (TypeGrille::cases() as $type) {
            if (GrilleSimulateur::duType($type)->exists()) {
                continue;
            }
            $depart = GrilleSimulateur::depart($type);
            GrilleSimulateur::create([
                'type' => $type, 'date_effet' => '2026-01-01', 'officielle' => $depart['officielle'], 'parametres' => $depart['parametres'],
                'note' => $type === TypeGrille::Credit ? 'Taux d’exemple : aucun taux de crédit n’est publié par ACEP.' : 'Taux publiés sur acep-bf.com.',
            ]);
        }
    }
}
