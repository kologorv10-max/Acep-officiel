<?php

use App\Models\ConditionTarifaire;
use App\Models\Menu;
use App\Models\Produit;
use App\Models\Redirection;
use App\Support\ContenusEditeur;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Fiche « Crédit Flash » (demande du 18/12/2026) dans une base existante, avec les seules informations officielles :
 * FAQ d'ACEP (crédit d'urgence décaissé le jour même, réservé aux clients ayant un historique de crédit) et
 * conditions tarifaires du 06/01/2025 (commission de 6 %). Ni montant, ni durée, ni taux : pas de simulateur.
 * Rejouable ; sans effet sur une base vide (ProduitSeeder lit database/data/produits.json).
 */
return new class extends Migration
{
    private const SLUG = 'credit-flash';

    public function up(): void
    {
        if (! Schema::hasTable('produits') || Produit::withTrashed()->count() === 0) {
            return;
        }

        // Lignes et redirection d'abord : le corps de la fiche affiche les conditions tarifaires qui la concernent
        if (Schema::hasTable('conditions_tarifaires')) {
            foreach (ConditionTarifaire::where('cle', 'flash')->get() as $ligne) {
                if (! in_array(self::SLUG, $ligne->produits ?? [], true)) {
                    $ligne->update(['produits' => [...($ligne->produits ?? []), self::SLUG]]);
                }
            }
        }

        if (Schema::hasTable('redirections')) {
            Redirection::where('source', '/portfolio/credit-flash')->where('destination', '/credit')
                ->get()->each->update(['destination' => '/produits/credit-flash', 'note' => 'Crédit Flash']);
        }

        $donnees = collect(json_decode(file_get_contents(database_path('data/produits.json')), true, flags: JSON_THROW_ON_ERROR))->keyBy('slug');

        if (! Produit::withTrashed()->where('slug', self::SLUG)->exists()) {
            $fiche = $donnees[self::SLUG];
            foreach ((new Produit)->translatable as $champ) {
                if (($fiche[$champ] ?? null) === null || $fiche[$champ] === []) {
                    unset($fiche[$champ]);
                } else {
                    $fiche[$champ] = ['fr' => $fiche[$champ]];
                }
            }
            $produit = Produit::create($fiche);
            ContenusEditeur::convertirProduit($produit, remplacer: true);

            // Place dans les menus : après le Crédit PME, avant les cautions
            foreach ($donnees as $slug => $d) {
                Produit::withTrashed()->where('slug', $slug)->update(['ordre' => $d['ordre']]);
            }
        }

        // Pied de page : colonne Crédit (liens fixes), après le Crédit PME, si la fiche n'y est pas déjà
        $menu = Schema::hasTable('menus') ? Menu::where('emplacement', 'pied_1')->first() : null;
        if ($menu) {
            $elements = $menu->getTranslation('elements', 'fr', false) ?: [];
            if (! collect($elements)->contains('page', '/produits/credit-flash')) {
                $rang = collect($elements)->search(fn ($e) => ($e['page'] ?? null) === '/produits/credit-pme');
                array_splice($elements, $rang === false ? count($elements) : $rang + 1, 0, [
                    ['page' => '/produits/credit-flash', 'type' => 'page', 'icone' => null, 'libelle' => 'Crédit Flash'],
                ]);
                $menu->setTranslation('elements', 'fr', $elements)->save();
            }
        }
    }

    public function down(): void
    {
        // Fiche gardée : elle a pu être modifiée au back office.
    }
};
