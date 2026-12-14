<?php

namespace App\Support;

use App\Models\Article;
use App\Models\OffreEmploi;
use App\Models\PageSite;
use App\Models\Produit;
use Illuminate\Routing\Route as RouteLaravel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

/**
 * Plan du site XML (/sitemap.xml), avec la version anglaise de chaque page (xhtml:link hreflang).
 * Pages du code : routes GET sans paramètre du groupe « langue:fr » (routes/site.php) ; pages tirées de la base :
 * pages de l'éditeur publiées, fiches produits et services publiées, actualités visibles, offres qui ont une page.
 */
class PlanDuSite
{
    /** Durée de mise en cache du plan du site (secondes). */
    public const DUREE_CACHE = 3600;

    /** @return list<array{chemin: string, modifie: ?Carbon}> */
    public static function entrees(): array
    {
        $pagesDuCode = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RouteLaravel $r) => in_array('GET', $r->methods(), true)
                && in_array('langue:fr', $r->gatherMiddleware(), true)
                && ! str_contains($r->uri(), '{')
                && ! array_key_exists('destination', $r->defaults))  // Route::redirect
            ->map(fn (RouteLaravel $r) => ['chemin' => '/'.ltrim($r->uri(), '/'), 'modifie' => null]);

        $pagesSite = PageSite::publiees()->get()
            ->filter(fn (PageSite $p) => filled($p->getTranslation('html', 'fr', false)))
            ->map(fn (PageSite $p) => ['chemin' => self::chemin($p->url()), 'modifie' => $p->updated_at]);
        $produits = Produit::publies()->get()->map(fn (Produit $p) => ['chemin' => self::chemin($p->url()), 'modifie' => $p->updated_at]);
        $articles = Article::visibles()->get()->map(fn (Article $a) => ['chemin' => self::chemin($a->url()), 'modifie' => $a->updated_at]);
        $offres = OffreEmploi::publiees()->get()->filter->aUnePage()
            ->map(fn (OffreEmploi $o) => ['chemin' => self::chemin($o->url()), 'modifie' => $o->updated_at]);

        // Une page du code reprise dans l'éditeur garde son adresse : la date de l'éditeur l'emporte
        return $pagesSite->concat($pagesDuCode)->concat($produits)->concat($articles)->concat($offres)
            ->unique('chemin')->sortBy('chemin')->values()->all();
    }

    public static function xml(): string
    {
        $base = rtrim(config('app.url'), '/');
        $adresse = fn (string $langue, string $chemin) => $base.($langue === 'en' ? '/en'.($chemin === '/' ? '' : $chemin) : $chemin);
        $echapper = fn (string $texte) => htmlspecialchars($texte, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $lignes = ['<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'];
        foreach (self::entrees() as $e) {
            foreach (array_keys(Langues::LANGUES) as $langue) {
                $lignes[] = '  <url>';
                $lignes[] = '    <loc>'.$echapper($adresse($langue, $e['chemin'])).'</loc>';
                if ($e['modifie']) {
                    $lignes[] = '    <lastmod>'.$e['modifie']->toAtomString().'</lastmod>';
                }
                foreach (array_keys(Langues::LANGUES) as $autre) {
                    $lignes[] = '    <xhtml:link rel="alternate" hreflang="'.$autre.'" href="'.$echapper($adresse($autre, $e['chemin'])).'"/>';
                }
                $lignes[] = '    <xhtml:link rel="alternate" hreflang="x-default" href="'.$echapper($adresse('fr', $e['chemin'])).'"/>';
                $lignes[] = '  </url>';
            }
        }
        $lignes[] = '</urlset>';

        return implode("\n", $lignes)."\n";
    }

    /** Chemin d'une adresse générée en français (« http://…/produits/x » → « /produits/x »). */
    private static function chemin(string $url): string
    {
        return '/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');
    }
}
