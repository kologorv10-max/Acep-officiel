<?php

use App\Enums\TypeGrille;
use App\Models\GrilleSimulateur;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Audit du 19/12/2026 : durées minimale et maximale de chaque formule d'épargne (Conditions tarifaires du 06/01/2025) dans
 * la grille en vigueur et les grilles à venir. Djigui : 6 mois minimum, et non 6 mois imposés. Les taux ne changent pas ;
 * une durée déjà saisie au back office est gardée.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('grilles_simulateur')) {
            return;
        }
        $durees = collect(GrilleSimulateur::depart(TypeGrille::Epargne)['parametres']['formules'])->keyBy('cle');
        foreach (GrilleSimulateur::query()->duType(TypeGrille::Epargne)->get() as $grille) {
            if ($grille->etat() === 'Remplacée') {
                continue;
            }
            $parametres = $grille->parametres;
            foreach ($parametres['formules'] ?? [] as $n => $formule) {
                if (! ($depart = $durees[$formule['cle']] ?? null) || array_key_exists('duree_min', $formule)) {
                    continue;
                }
                if ($formule['cle'] === 'djigui' && (int) ($formule['duree_fixe'] ?? 0) === 6) {
                    $formule['duree_fixe'] = null;
                }
                $parametres['formules'][$n] = $formule + ['duree_min' => $depart['duree_min'], 'duree_max' => $depart['duree_max']];
            }
            DB::table('grilles_simulateur')->where('id', $grille->id)->update(['parametres' => json_encode($parametres, JSON_UNESCAPED_UNICODE)]);
        }
    }

    public function down(): void {}
};
