<?php

use App\Models\Menu;
use App\Models\Produit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Remarque d'ACEP après le test du site (18/12/2026) : « les épargnes spécifiques : éducation, projet, logement,
 * sounoogo & pèlerinage ». Le pied de page n'en citait que trois : Sounoogo et Pèlerinage ajoutés, les cinq rangées
 * dans l'ordre d'ACEP (pied de page et sous-menu Épargne de l'en-tête, qui suit l'ordre des fiches).
 * Rejouable ; sans effet sur une base vide (données de départ déjà à jour).
 */
return new class extends Migration
{
    /** Ordre d'ACEP : chemin => [ordre de la fiche, libellé du pied de page]. */
    private const EPARGNES = [
        '/produits/epargne-education' => [7, 'Épargne Éducation'],
        '/produits/epargne-projet' => [8, 'Épargne Projet'],
        '/produits/epargne-logement' => [9, 'Épargne Logement'],
        '/produits/epargne-sounoogo' => [10, 'Épargne Sounoogo'],
        '/produits/epargne-pelerinage' => [11, 'Épargne Pèlerinage'],
    ];

    public function up(): void
    {
        if (Schema::hasTable('produits')) {
            foreach (self::EPARGNES as $chemin => [$ordre]) {
                Produit::withTrashed()->where('slug', basename($chemin))->update(['ordre' => $ordre]);
            }
        }

        $menu = Schema::hasTable('menus') ? Menu::where('emplacement', 'pied_2')->first() : null;
        if (! $menu) {
            return;
        }
        $elements = $menu->getTranslation('elements', 'fr', false) ?: [];
        $chemins = array_keys(self::EPARGNES);
        $premier = collect($elements)->search(fn ($e) => in_array($e['page'] ?? null, $chemins, true));
        if ($premier === false) {
            return; // colonne refaite à la main sans les fiches d'épargne : on n'y touche pas
        }
        // Les épargnes spécifiques déjà présentes gardent leur libellé ; les manquantes sont ajoutées
        $existants = collect($elements)->filter(fn ($e) => in_array($e['page'] ?? null, $chemins, true))->keyBy('page');
        $bloc = collect(self::EPARGNES)->map(fn ($v, $chemin) => $existants[$chemin] ?? ['type' => 'page', 'page' => $chemin, 'libelle' => $v[1]])->values()->all();
        $autres = collect($elements)->reject(fn ($e) => in_array($e['page'] ?? null, $chemins, true))->values()->all();
        array_splice($autres, $premier, 0, $bloc);
        if ($autres !== $elements) {
            $menu->setTranslation('elements', 'fr', $autres)->save();
        }
    }

    public function down(): void
    {
        // Rien : ordre et liens modifiables dans Apparence › Menus.
    }
};
