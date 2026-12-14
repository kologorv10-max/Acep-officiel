<?php

namespace Database\Seeders;

use App\Models\Redirection;
use Illuminate\Database\Seeder;

/**
 * Table de correspondance des adresses de acep-bf.com (§5.3), database/data/redirections.json.
 * Rejouable : une règle modifiée dans le back office n'est pas écrasée (seules les règles absentes sont créées).
 */
class RedirectionSeeder extends Seeder
{
    public function run(): void
    {
        $donnees = json_decode(file_get_contents(database_path('data/redirections.json')), true);

        foreach ($donnees['redirections'] as $r) {
            Redirection::firstOrCreate(['source' => Redirection::normaliser($r['source'], joker: true)], [
                'destination' => $r['destination'],
                'code' => $r['code'] ?? 301,
                'note' => $r['note'] ?? 'Ancienne adresse de acep-bf.com',
            ]);
        }
    }
}
