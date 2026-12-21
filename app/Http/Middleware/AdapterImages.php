<?php

namespace App\Http\Middleware;

use App\Support\ImagesAdaptees;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as ReponseHtml;
use Symfony\Component\HttpFoundation\Response;

/** Pages du site : images à la taille de l'écran et chargées à l'approche (App\Support\ImagesAdaptees). */
class AdapterImages
{
    public function handle(Request $request, Closure $next): Response
    {
        $reponse = $next($request);
        if ($reponse instanceof ReponseHtml && $request->isMethod('GET') && str_contains((string) $reponse->headers->get('Content-Type', 'text/html'), 'text/html')) {
            $vue = $reponse->original; // la vue reste lisible par les tests (assertViewHas)
            $reponse->setContent(ImagesAdaptees::appliquer((string) $reponse->getContent()));
            $reponse->original = $vue;
        }

        return $reponse;
    }
}
