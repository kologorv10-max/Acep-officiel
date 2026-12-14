<?php

namespace App\Http\Middleware;

use App\Support\Statistiques;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Statistiques de fréquentation : compte la page vue une fois la réponse envoyée (terminate), sans cookie ni script.
 * Posé sur les pages publiques (routes/site.php, alias « compter » dans bootstrap/app.php).
 */
class CompterVisite
{
    public function handle(Request $requete, Closure $suite): Response
    {
        return $suite($requete);
    }

    public function terminate(Request $requete, Response $reponse): void
    {
        if (Statistiques::doitCompter($requete, $reponse)) {
            Statistiques::enregistrer($requete);
        }
    }
}
