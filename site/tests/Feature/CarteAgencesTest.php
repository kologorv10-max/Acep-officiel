<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Settings\ParametresSite;
use Database\Seeders\ContenusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Étape 6b : carte des agences (fonds de carte) et données structurées des agences pour le référencement local. */
class CarteAgencesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContenusSeeder::class);
    }

    private function jsonLd(string $page): array
    {
        $html = $this->get($page)->assertOk()->getContent();
        $this->assertSame(1, preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $blocs), "un seul bloc JSON-LD sur $page");

        return json_decode($blocs[1][0], true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_une_fiche_par_agence_publiee_gps_seulement_si_verifie(): void
    {
        $donnees = $this->jsonLd('/agences');
        $agences = Agence::query()->publiees()->get();
        $this->assertSame('https://schema.org', $donnees['@context']);
        $this->assertCount($agences->count(), $donnees['@graph']);
        $this->assertSame(11, $agences->count());

        foreach ($agences as $i => $agence) {
            $fiche = $donnees['@graph'][$i];
            $this->assertSame('FinancialService', $fiche['@type']);
            $this->assertStringContainsString($agence->nom, $fiche['name']);
            $this->assertSame([$agence->ville, 'BF'], [$fiche['address']['addressLocality'], $fiche['address']['addressCountry']]);
            $this->assertSame('Mo-Fr 07:30-16:00', $fiche['openingHours']);
            $this->assertSame($agence->gps_verifie, isset($fiche['geo']), "position de {$agence->slug}");
        }
        $this->assertTrue(Agence::where('gps_verifie', false)->exists(), 'au moins une agence au GPS approximatif (sans geo)');

        // Agence dépubliée : absente
        $agences->first()->update(['publie' => false]);
        $this->app->forgetScopedInstances();
        $this->assertCount(10, $this->jsonLd('/agences')['@graph']);
    }

    public function test_horaires_au_format_schema_org(): void
    {
        $p = app(ParametresSite::class);
        $this->assertSame('Mo-Fr 07:30-16:00', $p->horairesSchema());
        $p->jours_ouverture = 'Lundi – samedi';
        $this->assertSame('Mo-Sa 07:30-16:00', $p->horairesSchema());
        $p->jours_ouverture = 'Tous les jours ouvrables';
        $this->assertNull($p->horairesSchema());
    }

    public function test_politique_de_confidentialite_cite_les_services_tiers(): void
    {
        $this->get('/confidentialite')->assertOk()
            ->assertSee('OpenStreetMap ou Esri')->assertSee('Cloudflare Turnstile')->assertDontSee('lettre d’information')->assertDontSee('Lettre d’information');
        $this->get('/agences')->assertSee('<link rel="preconnect" href="https://server.arcgisonline.com" crossorigin>', false);
    }
}
