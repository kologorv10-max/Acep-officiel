<?php

use App\Models\ConditionTarifaire;
use App\Models\Menu;
use App\Models\Produit;
use App\Models\Redirection;
use App\Support\ContenusEditeur;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Remarque d'ACEP après le test du site (18/12/2026) : « Crédit TPE et TPE+ (1 page), Crédit PME et Crédit Flash ».
 * La fiche credit-tpe présente les deux paliers (TPE dès 100 000 F, TPE+ dès 15 M F) ; la fiche credit-tpe-plus est
 * dépubliée (gardée au back office) et son adresse redirigée vers credit-tpe ; lignes des conditions tarifaires,
 * pied de page et ordre des fiches suivent. Contenu de l'éditeur de credit-tpe refait seulement s'il n'a jamais été
 * publié depuis l'éditeur (une seule publication : celle du passage dans l'éditeur).
 * Rejouable ; sans effet sur une base vide (données de départ déjà à jour).
 */
return new class extends Migration
{
    private const CHAMPS = ['nom', 'nom_menu', 'accroche_menu', 'description', 'sous_titre', 'pour_quoi', 'chiffres', 'faq'];

    public function up(): void
    {
        if (! Schema::hasTable('produits') || ! Produit::withTrashed()->exists()) {
            return;
        }
        $donnees = collect(json_decode(file_get_contents(database_path('data/produits.json')), true, flags: JSON_THROW_ON_ERROR))->keyBy('slug');

        if (Schema::hasTable('conditions_tarifaires')) {
            foreach (ConditionTarifaire::all() as $ligne) {
                $produits = $ligne->produits ?? [];
                if (in_array('credit-tpe-plus', $produits, true)) {
                    $ligne->update(['produits' => array_values(array_unique(array_map(fn ($p) => $p === 'credit-tpe-plus' ? 'credit-tpe' : $p, $produits)))]);
                }
            }
        }

        $tpe = Produit::withTrashed()->where('slug', 'credit-tpe')->first();
        if ($tpe) {
            foreach (self::CHAMPS as $champ) {
                $tpe->setTranslation($champ, 'fr', $donnees['credit-tpe'][$champ]);
            }
            if ($tpe->isDirty()) {
                $tpe->save();
                if ($tpe->versions()->where('type', 'publication')->count() <= 1) {
                    ContenusEditeur::convertirProduit($tpe, remplacer: true);
                }
            }
        }
        Produit::withTrashed()->where('slug', 'credit-tpe-plus')->where('publie', true)->get()->each->update(['publie' => false]);
        foreach ($donnees as $slug => $d) {
            Produit::withTrashed()->where('slug', $slug)->update(['ordre' => $d['ordre']]);
        }

        if (Schema::hasTable('redirections') && ! Redirection::where('source', '/produits/credit-tpe-plus')->exists()) {
            Redirection::create(['source' => '/produits/credit-tpe-plus', 'destination' => '/produits/credit-tpe', 'code' => 301, 'actif' => true,
                'note' => 'Crédit TPE+ présenté avec le Crédit TPE (même fiche)']);
        }

        $menu = Schema::hasTable('menus') ? Menu::where('emplacement', 'pied_1')->first() : null;
        if ($menu) {
            $elements = $menu->getTranslation('elements', 'fr', false) ?: [];
            $nouveaux = collect($elements)
                ->reject(fn ($e) => ($e['page'] ?? null) === '/produits/credit-tpe-plus')
                ->map(fn ($e) => ($e['page'] ?? null) === '/produits/credit-tpe' && ($e['libelle'] ?? '') === 'Crédit TPE' ? ['libelle' => 'Crédit TPE et TPE+'] + $e : $e)
                ->values()->all();
            if ($nouveaux !== $elements) {
                $menu->setTranslation('elements', 'fr', $nouveaux)->save();
            }
        }
    }

    public function down(): void
    {
        // Rien : fiche TPE+ republiable au back office (Contenus › Produits et services).
    }
};
