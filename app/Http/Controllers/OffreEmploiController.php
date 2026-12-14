<?php

namespace App\Http\Controllers;

use App\Models\OffreEmploi;
use Illuminate\View\View;

/** /recrutements/{slug} : détail d'une offre publiée qui a une description. */
class OffreEmploiController extends Controller
{
    public function show(string $slug): View
    {
        $offre = OffreEmploi::publiees()->where('slug', $slug)->firstOrFail();
        abort_unless($offre->aUnePage(), 404);

        \App\Support\Langues::langueDuContenu($offre, 'description');

        return view('recrutements.offre', compact('offre'));
    }
}
