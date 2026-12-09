<?php

namespace App\Support;

use App\Models\Article;
use App\Models\ImageSite;
use App\Models\Produit;

/**
 * Passage des actualités et des fiches produits dans l'éditeur visuel (étape 4d ; commande contenus:editeur,
 * ContenusEditeurSeeder). Rejouable : un élément déjà passé n'est pas touché, sauf $remplacer.
 * - fiche produit : le corps (modèle commun produits/corps, d'après ses champs) devient son contenu, avec les blocs
 *   « Simulateur d'une fiche produit » et « Être rappelé » et les jetons des coordonnées ;
 * - actualité : son texte, nettoyé comme un enregistrement de l'éditeur ;
 * - les deux : photo de public/images reliée à la photo d'origine de la médiathèque (créée au besoin).
 * Le contenu est mis en ligne et en brouillon à l'identique ; la visibilité (publiée ou non) ne change pas.
 */
class ContenusEditeur
{
    /** @return array{produits: int, articles: int} nombre d'éléments passés dans l'éditeur */
    public static function convertirTout(bool $remplacer = false): array
    {
        $produits = Produit::withTrashed()->get()->filter(fn (Produit $p) => self::convertirProduit($p, $remplacer))->count();
        $articles = Article::withTrashed()->get()->filter(fn (Article $a) => self::convertirArticle($a, $remplacer))->count();

        return ['produits' => $produits, 'articles' => $articles];
    }

    /** Corps d'une fiche tel que l'éditeur le reprend (repères de blocs, jetons, sans commentaires, nettoyé). */
    public static function corpsProduit(Produit $produit): string
    {
        $html = PagesRemplacables::pendantReprise(fn () => view('produits.corps', ['p' => $produit->pourFiche()])->render());

        return trim(NettoyageHtml::html((string) preg_replace('/<!--.*?-->/s', '', $html)));
    }

    public static function convertirProduit(Produit $produit, bool $remplacer = false): bool
    {
        self::relierImage($produit);
        if (! $remplacer && filled($produit->getTranslation('brouillon_html', 'fr', false))) {
            $produit->isDirty() && $produit->save();

            return false;
        }
        self::mettreEnPlace($produit, self::corpsProduit($produit));

        return true;
    }

    public static function convertirArticle(Article $article, bool $remplacer = false): bool
    {
        self::relierImage($article);
        if (! $remplacer && filled($article->getTranslation('brouillon_html', 'fr', false))) {
            $article->isDirty() && $article->save();

            return false;
        }
        self::mettreEnPlace($article, trim(NettoyageHtml::html(HtmlSur::nettoyer((string) $article->getTranslation('contenu', 'fr', false)))));

        return true;
    }

    /** Contenu en ligne et brouillon identiques ; projet vide : l'éditeur part du HTML. */
    private static function mettreEnPlace(Article|Produit $element, string $html): void
    {
        $element->setTranslation('contenu', 'fr', $html);
        $element->setTranslation('css', 'fr', '');
        $element->setTranslation('brouillon_html', 'fr', $html);
        $element->setTranslation('brouillon_css', 'fr', '');
        $element->setTranslation('brouillon_projet', 'fr', '');
        $element->save();
    }

    /** Photo de public/images → photo d'origine de la médiathèque (image_id). */
    private static function relierImage(Article|Produit $element): void
    {
        if ($element->image_id || blank($element->image)) {
            return;
        }
        $image = ImageSite::firstOrCreate(['origine' => 'images/'.$element->image]);
        if (blank($image->getTranslation('description', 'fr', false)) && filled($alt = $element->getTranslation('image_alt', 'fr', false))) {
            $image->setTranslation('description', 'fr', $alt)->save();
        }
        $element->image_id = $image->id;
    }
}
