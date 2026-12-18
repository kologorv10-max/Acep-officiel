<?php

use App\Models\ConditionTarifaire;
use App\Models\Document;
use App\Models\PageSite;
use App\Models\Produit;
use App\Support\ContenusEditeur;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Demande d'ACEP (18/12/2026) : les frais du compte et des services ne s'affichent plus sur le site.
 * - lignes des tableaux « Gestion du compte », « Attestations », « Autres services (Mobile Money) » dépubliées
 *   (gardées au back office : republiables d'une case) ;
 * - section « 4. Frais du compte et des services » retirée de la page Services (sections suivantes renumérotées) ;
 * - page Conditions tarifaires : introduction sans ces rubriques, plus de bouton du PDF ;
 * - PDF signé des conditions dépublié (il contient tous les frais) ;
 * - fiches SMS Banking, Mobile Money et Attestations sans aucun prix (contenu de l'éditeur refait seulement pour une
 *   fiche jamais retouchée).
 * Rejouable ; sans effet sur une base vide (données de départ déjà à jour).
 */
return new class extends Migration
{
    private const TABLEAUX = ['compte', 'attestations', 'mobile'];

    private const FICHES = ['sms-banking', 'mobile-money', 'attestations'];

    private const CHAMPS = ['chiffres', 'faq'];

    public function up(): void
    {
        if (Schema::hasTable('conditions_tarifaires')) {
            ConditionTarifaire::whereIn('tableau', self::TABLEAUX)->where('publie', true)->get()->each->update(['publie' => false]);
        }
        if (Schema::hasTable('documents')) {
            Document::where('slug', 'conditions-tarifaires-2025')->where('publie', true)->get()->each->update(['publie' => false]);
        }
        if (Schema::hasTable('produits') && Produit::withTrashed()->exists()) {
            $this->fiches();
        }
        if (Schema::hasTable('pages_site')) {
            $this->pages();
        }
    }

    private function fiches(): void
    {
        $donnees = collect(json_decode(file_get_contents(database_path('data/produits.json')), true, flags: JSON_THROW_ON_ERROR))->keyBy('slug');
        foreach (self::FICHES as $slug) {
            $fiche = Produit::withTrashed()->where('slug', $slug)->first();
            if (! $fiche) {
                continue;
            }
            foreach (self::CHAMPS as $champ) {
                $fiche->setTranslation($champ, 'fr', $donnees[$slug][$champ]);
            }
            if ($fiche->isDirty()) {
                $fiche->save();
                if ($fiche->versions()->count() <= 1) {
                    ContenusEditeur::convertirProduit($fiche, remplacer: true);
                }
            }
        }
    }

    private function pages(): void
    {
        $remplacements = [
            'services' => [
                '~<div data-acep-bloc="conditions-tarifaires" data-rubrique="services"[^>]*></div>\s*~' => '',
                '~(data-acep-bloc="formulaire-signaler" data-numero=)"5"~' => '$1"4"',
                '~(data-acep-bloc="formulaire-contact" data-numero=)"6"~' => '$1"5"',
            ],
            'conditions-tarifaires' => [
                '~ : compte, crédit, épargne, cautions, attestations, Mobile Money\.~u' => ' : crédit, épargne et cautions.',
                '~Toutes nos conditions débitrices et créditrices : compte, crédit, épargne, cautions, attestations et Mobile Money\.~u' => 'Nos conditions de crédit, d’épargne et de cautions.',
                '~<a\b[^>]*href="[^"]*conditions-tarifaires-2025/telecharger"[^>]*>.*?</a>\s*~su' => '',
                // « Simuler mon crédit » devient le bouton plein (comme dans le gabarit)
                '~(<a href="/credit#simulateur" class="[^"]*) bg-white text-brand shadow-card"~' => '$1 bg-brand text-white shadow-[0_8px_20px_rgb(30_83_71/.32)] hover:bg-brand-deep"',
            ],
        ];
        foreach ($remplacements as $slug => $regles) {
            $page = PageSite::withTrashed()->where('slug', $slug)->first();
            if (! $page) {
                continue;
            }
            foreach (['html', 'brouillon_html', 'meta_description'] as $champ) {
                $avant = $page->getTranslation($champ, 'fr', false);
                if (! is_string($avant) || $avant === '') {
                    continue;
                }
                $apres = preg_replace(array_keys($regles), array_values($regles), $avant);
                if ($apres !== $avant) {
                    $page->setTranslation($champ, 'fr', $apres);
                    if ($champ === 'brouillon_html') {
                        $page->setTranslation('brouillon_projet', 'fr', null);
                    }
                }
            }
            if ($page->isDirty()) {
                $page->saveQuietly();
            }
        }
    }

    public function down(): void
    {
        // Choix d'ACEP : pas de retour automatique (les lignes se republient au back office).
    }
};
