<?php

namespace App\Http\Controllers;

use App\Support\CatalogueProduits;
use Illuminate\View\View;

/** Fiches produits (/produits/{slug}) : modèle commun produits/fiche, données provisoires de CatalogueProduits. */
class ProduitController extends Controller
{
    public function show(string $slug): View
    {
        $fiche = CatalogueProduits::trouver($slug);
        abort_if($fiche === null, 404);

        return view('produits.fiche', ['p' => $fiche]);
    }
}
