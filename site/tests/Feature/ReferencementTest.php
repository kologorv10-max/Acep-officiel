<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Produit;
use Database\Seeders\ActualitesDocumentsOffresSeeder;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\ProduitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Plan du site XML (/sitemap.xml) et robots.txt : pages publiées seulement, FR et EN, site fermé hors production. */
class ReferencementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([ContenusSeeder::class, ProduitSeeder::class, ActualitesDocumentsOffresSeeder::class]);
    }

    /** @return list<string> */
    private function adresses(): array
    {
        Cache::forget('referencement.plan-du-site');
        $reponse = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($reponse->getContent());
        $this->assertNotFalse($xml, 'XML invalide');

        return array_map(fn ($u) => (string) $u->loc, iterator_to_array($xml->url, false));
    }

    public function test_plan_du_site_en_francais_et_en_anglais(): void
    {
        $base = rtrim(config('app.url'), '/');
        $adresses = $this->adresses();

        foreach (['/', '/credit', '/epargne', '/agences', '/contact', '/actualites', '/produits/credit-tpe', '/actualites/don-de-sang'] as $chemin) {
            $this->assertContains($base.$chemin, $adresses, $chemin);
            $this->assertContains($base.'/en'.($chemin === '/' ? '' : $chemin), $adresses, '/en'.$chemin);
        }
        $this->assertSame(count($adresses), count(array_unique($adresses)));
        $this->assertStringContainsString('hreflang="x-default"', $this->get('/sitemap.xml')->getContent());
    }

    public function test_chaque_adresse_du_plan_repond(): void
    {
        $base = rtrim(config('app.url'), '/');
        foreach ($this->adresses() as $url) {
            $this->get(substr($url, strlen($base)) ?: '/')->assertOk();
        }
    }

    public function test_contenus_non_publies_absents(): void
    {
        Produit::where('slug', 'credit-pme')->update(['publie' => false]);
        Article::where('slug', 'don-de-sang')->update(['publie_le' => now()->addWeek()]);

        $adresses = implode("\n", $this->adresses());
        $this->assertStringNotContainsString('/produits/credit-pme', $adresses);
        $this->assertStringNotContainsString('/actualites/don-de-sang', $adresses);
        $this->assertStringNotContainsString('/admin', $adresses);
        $this->assertStringNotContainsString('/formulaires', $adresses);
    }

    public function test_robots_ferme_hors_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee("Disallow: /\n", false)->assertDontSee('Sitemap:');
    }

    public function test_robots_ouvert_en_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->get('/robots.txt')->assertOk()
            ->assertSee('Disallow: /admin', false)
            ->assertSee('Sitemap: '.url('/sitemap.xml'), false)
            ->assertDontSee("Disallow: /\n", false);
    }
}
