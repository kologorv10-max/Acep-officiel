<?php

use App\Models\ConditionTarifaire;
use App\Models\PageSite;
use App\Models\Produit;
use App\Support\BlocsDynamiques;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Encadrés « Conditions tarifaires » dans les contenus déjà en base (13/12/2026, demande de l'utilisateur : chaque condition
 * dans sa rubrique) : pages Crédit (3), Épargne (4), Services (4) et fiches concernées (avant le simulateur, sinon avant
 * la FAQ), comme dans les gabarits ; page /conditions-tarifaires refaite depuis son gabarit (bloc « complète »).
 * Rejouable : un contenu qui a déjà le bloc n'est pas touché ; repère introuvable (page retouchée) : rien. Le projet
 * GrapesJS du brouillon modifié est vidé (l'éditeur repart du HTML). Installation neuve : gabarits et seeders.
 */
return new class extends Migration
{
    /** Page => [motif du repère voisin, avant|après, options du bloc]. */
    private const PAGES = [
        'credit' => ['/<div data-acep-bloc="simulateur-rapide"[^>]*><\/div>/', 'avant', ['rubrique' => 'credit', 'titre' => '3']],
        'epargne' => ['/<div data-acep-bloc="simulateur-epargne"[^>]*><\/div>/', 'apres', ['rubrique' => 'epargne', 'titre' => '4', 'fond' => 'vert']],
        'services' => ['/<section class="bg-brand py-8 text-white/', 'avant', ['rubrique' => 'services', 'titre' => '4', 'fond' => 'vert']],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('produits') || Produit::withTrashed()->count() === 0) {
            return;
        }
        foreach (self::PAGES as $slug => [$motif, $position, $options]) {
            if ($page = PageSite::withTrashed()->where('slug', $slug)->first()) {
                $this->inserer($page, ['html', 'brouillon_html'], $motif, $position, BlocsDynamiques::repere('conditions-tarifaires', $options));
            }
        }

        foreach (Produit::withTrashed()->get() as $fiche) {
            if (! ConditionTarifaire::tableaux(array_keys(ConditionTarifaire::TABLEAUX), $fiche->slug)) {
                continue;
            }
            $repere = BlocsDynamiques::repere('conditions-tarifaires', ['produit' => $fiche->slug, 'fond' => $fiche->pieces ? 'vert' : 'blanc']);
            $motif = str_contains((string) $fiche->getTranslation('contenu', 'fr', false), 'data-acep-bloc="simulateur-fiche"')
                ? '/<div data-acep-bloc="simulateur-fiche"[^>]*><\/div>/' : '/<section id="faq-/';
            $this->inserer($fiche, ['contenu', 'brouillon_html'], $motif, 'avant', $repere);
        }

        // Page complète : son contenu de l'éditeur venait du premier gabarit (tableaux écrits en dur), refait avec le bloc
        $page = PageSite::where('slug', 'conditions-tarifaires')->first();
        if ($page && ! str_contains((string) $page->getTranslation('html', 'fr', false), 'data-acep-bloc="conditions-tarifaires"')) {
            PageSite::reprendre('conditions-tarifaires', publier: (bool) $page->publie, remplacer: true);
        }
    }

    private function inserer(Model $element, array $champs, string $motif, string $position, string $repere): void
    {
        $modifie = false;
        foreach ($champs as $champ) {
            foreach ($element->getTranslations($champ) as $langue => $html) {
                if (! is_string($html) || str_contains($html, 'data-acep-bloc="conditions-tarifaires"') || ! preg_match($motif, $html, $m, PREG_OFFSET_CAPTURE)) {
                    continue;
                }
                $endroit = $position === 'avant' ? $m[0][1] : $m[0][1] + strlen($m[0][0]);
                $element->setTranslation($champ, $langue, substr($html, 0, $endroit)."\n".$repere."\n".substr($html, $endroit));
                if ($champ === 'brouillon_html') {
                    $element->setTranslation('brouillon_projet', $langue, null);
                }
                $modifie = true;
            }
        }
        if ($modifie) {
            $element->saveQuietly();
        }
    }

    public function down(): void {}
};
