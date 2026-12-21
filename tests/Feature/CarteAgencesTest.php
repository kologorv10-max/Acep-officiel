<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Settings\ParametresSite;
use App\Support\StatutAgence;
use Database\Seeders\ContenusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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
        $this->assertSame(17, $agences->count());

        foreach ($agences as $i => $agence) {
            $fiche = $donnees['@graph'][$i];
            $this->assertSame('FinancialService', $fiche['@type']);
            $this->assertStringContainsString($agence->nom, $fiche['name']);
            $this->assertSame([$agence->ville, 'BF'], [$fiche['address']['addressLocality'], $fiche['address']['addressCountry']]);
            $this->assertSame(['Mo-Fr 07:30-16:30', 'Sa 08:00-11:30'], $fiche['openingHours']);
            $this->assertSame($agence->gps_verifie, isset($fiche['geo']), "position de {$agence->slug}");
        }
        $this->assertTrue(Agence::where('gps_verifie', false)->exists(), 'au moins une agence au GPS approximatif (sans geo)');

        // Agence dépubliée : absente
        $agences->first()->update(['publie' => false]);
        $this->app->forgetScopedInstances();
        $this->assertCount(16, $this->jsonLd('/agences')['@graph']);
    }

    public function test_horaires_au_format_schema_org(): void
    {
        $p = app(ParametresSite::class);
        $this->assertSame('Mo-Fr 07:30-16:30', $p->horairesSchema());
        $p->jours_ouverture = 'Lundi – samedi';
        $this->assertSame('Mo-Sa 07:30-16:30', $p->horairesSchema());
        $p->jours_ouverture = 'Tous les jours ouvrables';
        $this->assertNull($p->horairesSchema());
    }

    public function test_samedi_dans_les_horaires_et_le_statut_des_agences(): void
    {
        $p = app(ParametresSite::class);
        $this->assertSame('Lun – ven · 7h30 – 16h30 · sam · 8h00 – 11h30', $p->horairesCourts());
        $this->assertSame('Lundi – vendredi, 7h30 – 16h30 ; samedi, 8h00 – 11h30', $p->horairesLongs());
        $this->assertSame('du lundi au vendredi de 7h30 à 16h30 et le samedi de 8h00 à 11h30', $p->horairesPhrase());
        $this->assertSame(['Mo-Fr 07:30-16:30', 'Sa 08:00-11:30'], $p->horairesSchemaListe());

        // Heure de Ouagadougou = UTC
        $a = fn (string $quand) => StatutAgence::maintenant($p, Carbon::parse($quand, 'UTC'));
        $this->assertSame([true, 'Ouvert · ferme à 11h30'], $a('2026-12-12 09:00')); // samedi
        $this->assertSame([false, 'Fermé · ouvre lundi à 7h30'], $a('2026-12-12 13:00')); // samedi après-midi
        $this->assertSame([false, 'Fermé · ouvre à 8h00'], $a('2026-12-11 17:00')); // vendredi soir
        $this->assertSame([true, 'Ouvert · ferme à 16h30'], $a('2026-12-14 10:00')); // lundi

        // Samedi vide = fermé le samedi
        $p->samedi_ouverture = null;
        $p->samedi_fermeture = null;
        $this->assertSame('Lun – ven · 7h30 – 16h30', $p->horairesCourts());
        $this->assertSame('du lundi au vendredi de 7h30 à 16h30', $p->horairesPhrase());
        $this->assertSame([false, 'Fermé · ouvre lundi à 7h30'], $a('2026-12-11 17:00'));
    }

    public function test_politique_de_confidentialite_cite_les_services_tiers(): void
    {
        $this->get('/confidentialite')->assertOk()
            ->assertSee('OpenStreetMap ou Esri')->assertSee('Cloudflare Turnstile')->assertDontSee('lettre d’information')->assertDontSee('Lettre d’information');
        $this->get('/agences')->assertSee('<link rel="dns-prefetch" href="https://server.arcgisonline.com">', false);
    }
}
