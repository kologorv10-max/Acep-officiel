<?php

namespace App\Http\Middleware;

use App\Support\Formulaires;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as ReponseHtml;
use Symfony\Component\HttpFoundation\Response;

/** Retour d'un formulaire refusé sans JavaScript : saisie rendue, champs en erreur nommés et marqués (Formulaires::restituer). */
class RestituerSaisie
{
    public function handle(Request $request, Closure $next): Response
    {
        $reponse = $next($request);
        $id = $request->hasSession() ? $request->session()->getOldInput('_formulaire') : null;
        if (is_string($id) && $request->session()->has('errors') && $reponse instanceof ReponseHtml) {
            $vue = $reponse->original;
            $reponse->setContent(Formulaires::restituer((string) $reponse->getContent(), $id, $request->session()->getOldInput(), $request->session()->get('errors')->getBag('default')->messages()));
            $reponse->original = $vue;
        }

        return $reponse;
    }
}
