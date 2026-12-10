<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use Illuminate\View\View;

/**
 * Fiches produits (/produits/{slug}) : en-tête d'après les champs de l'écran Produits, corps écrit dans l'éditeur
 * visuel (sinon le modèle commun produits/corps). Aperçu du brouillon de l'éditeur pour les comptes autorisés.
 */
class ProduitController extends Controller
{
    public function show(string $slug): View
    {
        $produit = Produit::query()->publies()->where('slug', $slug)->firstOrFail();

        return self::fiche($produit, 'contenu', 'css', \App\Support\Langues::langueDuContenu($produit, 'contenu'));
    }

    public function apercu(Produit $produit, string $langue): View
    {
        abort_unless(auth()->user()?->can('update', $produit), 403);
        abort_unless(array_key_exists($langue, \App\Support\Langues::LANGUES), 404);

        return self::fiche($produit, 'brouillon_html', 'brouillon_css', $langue, apercu: true);
    }

    private static function fiche(Produit $produit, string $champHtml, string $champCss, string $langue = 'fr', bool $apercu = false): View
    {
        $html = (string) $produit->getTranslation($champHtml, $langue, false);

        return view('produits.fiche', [
            'p' => $produit->pourFiche(),
            'corps' => filled($html) ? $html : null,
            'css' => (string) $produit->getTranslation($champCss, $langue, false),
            'apercu' => $apercu,
        ]);
    }
}
