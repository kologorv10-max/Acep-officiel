<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use Illuminate\View\View;

/** Fiches produits (/produits/{slug}) : modèle commun produits/fiche, fiches publiées de l'écran Produits. */
class ProduitController extends Controller
{
    public function show(string $slug): View
    {
        $produit = Produit::query()->publies()->where('slug', $slug)->firstOrFail();

        return view('produits.fiche', ['p' => $produit->pourFiche()]);
    }
}
