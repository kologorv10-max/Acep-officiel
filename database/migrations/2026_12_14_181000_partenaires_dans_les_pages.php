<?php

use App\Models\PageSite;
use App\Support\BlocsDynamiques;
use Illuminate\Database\Migrations\Migration;

/**
 * Logos des partenaires écrits en dur dans les pages Accueil et Qui sommes-nous déjà reprises dans l'éditeur : la liste
 * <ul> qui contient images/partenaires/ est remplacée par le repère du bloc « Partenaires » (comme dans les gabarits).
 * Rejouable : une page qui a déjà le bloc n'est pas touchée ; liste introuvable (page retouchée) : rien. Le projet
 * GrapesJS du brouillon modifié est vidé (l'éditeur repart du HTML).
 */
return new class extends Migration
{
    private const PAGES = [
        'accueil' => ['presentation' => 'bandeau', 'selection' => 'accueil'],
        'qui-sommes-nous' => ['presentation' => 'cartes', 'selection' => 'tous'],
    ];

    private const MOTIF = '#<ul\b[^>]*>(?:(?!</ul>).)*?images/partenaires/(?:(?!</ul>).)*?</ul>#s';

    public function up(): void
    {
        foreach (self::PAGES as $slug => $options) {
            $page = PageSite::withTrashed()->where('slug', $slug)->first();
            if (! $page) {
                continue;
            }
            $repere = BlocsDynamiques::repere('partenaires', $options);
            $modifie = false;
            foreach (['html', 'brouillon_html'] as $champ) {
                foreach ($page->getTranslations($champ) as $langue => $html) {
                    if (! is_string($html) || str_contains($html, 'data-acep-bloc="partenaires"') || ! preg_match(self::MOTIF, $html)) {
                        continue;
                    }
                    $page->setTranslation($champ, $langue, preg_replace(self::MOTIF, $repere, $html, 1));
                    if ($champ === 'brouillon_html') {
                        $page->setTranslation('brouillon_projet', $langue, null);
                    }
                    $modifie = true;
                }
            }
            if ($modifie) {
                $page->saveQuietly();
            }
        }
    }

    public function down(): void {}
};
