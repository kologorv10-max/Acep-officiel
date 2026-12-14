<?php

namespace App\Http\Middleware;

use App\Http\Controllers\PageSiteController;
use App\Models\PageSite;
use App\Support\PagesRemplacables;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages du code reprises dans l'éditeur visuel (PagesRemplacables) : à leur adresse d'origine, la version de l'éditeur
 * est servie dès qu'elle est en ligne (publiée, date passée, hors corbeille, avec un contenu) ; sinon le gabarit Blade.
 */
class ServirPageEditeur
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            // Chemin sans le préfixe de langue (/en/credit → credit) : même page de l’éditeur dans les deux langues
            $slug = PagesRemplacables::slugPourChemin(\App\Support\Langues::cheminSansLangue($request->path()));
            $page = $slug ? PageSite::query()->where('slug', $slug)->publiees()->first() : null;
            if ($page && filled($page->getTranslation('html', 'fr', false))) {
                return response(app(PageSiteController::class)->servir($page));
            }
        }

        return $next($request);
    }
}
