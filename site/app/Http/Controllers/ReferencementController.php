<?php

namespace App\Http\Controllers;

use App\Support\PlanDuSite;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/** Plan du site XML et fichier robots, générés automatiquement. */
class ReferencementController extends Controller
{
    public function planDuSite(): Response
    {
        $xml = Cache::remember('referencement.plan-du-site', PlanDuSite::DUREE_CACHE, fn () => PlanDuSite::xml());

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** Hors production (développement, préproduction), tout le site est fermé aux moteurs de recherche. */
    public function robots(): Response
    {
        $lignes = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /livewire', 'Disallow: /formulaires', '', 'Sitemap: '.url('/sitemap.xml')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lignes)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
