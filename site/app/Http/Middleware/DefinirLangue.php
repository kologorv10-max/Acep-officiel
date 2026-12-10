<?php

namespace App\Http\Middleware;

use App\Support\Langues;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Langue d'une route du site public (« langue:fr », « langue:en » : routes/web.php). La langue précédente est rétablie
 * après la réponse : sinon elle « déteint » sur la requête suivante dans les tests (constaté sur Acep-Burkina).
 */
class DefinirLangue
{
    public function handle(Request $request, Closure $next, string $langue = Langues::PAR_DEFAUT): Response
    {
        $avant = Langues::activer($langue);
        Langues::signalerNonTraduit(false);

        try {
            return $next($request);
        } finally {
            Langues::activer($avant);
        }
    }
}
