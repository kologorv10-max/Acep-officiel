<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\TextesSite;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Textes fixes des blocs de données modifiables sur place dans l'éditeur visuel (10/12/2026). */
class EditionBlocsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, ContenusSeeder::class]);
    }

    private function sources(string $html): array
    {
        $this->assertSame(1, preg_match('#<script type="application/json" class="acep-sources">(.*?)</script>#s', $html, $m));

        return json_decode($m[1], true);
    }

    public function test_apercu_d_un_bloc_avec_ses_textes_modifiables(): void
    {
        $this->actingAs(tap(User::factory()->create())->assignRole('communication'));
        $html = $this->get(route('pages-site.apercu-bloc', ['type' => 'formulaire-contact']))->assertOk()->getContent();
        $cles = array_column($this->sources($html), 'cle');
        $this->assertContains('Écrivez-nous', $cles);
        $this->assertContains('Envoyer', $cles);
        // Textes à paramètres exclus (ils se modifient dans Apparence › Textes du site)
        $this->assertEmpty(array_filter($cles, fn ($c) => TextesSite::parametres($c) !== []));
        // La langue de l'interface n'est pas touchée après l'aperçu
        $this->assertSame('Envoyer', __('Envoyer'));
    }

    public function test_modification_sur_place_pour_tout_le_site(): void
    {
        $this->actingAs(tap(User::factory()->create())->assignRole('communication'));
        $this->postJson(route('pages-site.texte-bloc'), ['cle' => 'Écrivez-nous', 'langue' => 'fr', 'valeur' => 'Écrivez-nous vite'])->assertOk();
        $this->app->forgetScopedInstances();
        $this->get('/contact')->assertSee('Écrivez-nous vite');
        $this->postJson(route('pages-site.texte-bloc'), ['cle' => 'Écrivez-nous', 'langue' => 'en', 'valeur' => 'Write to us soon'])->assertOk();
        $this->get('/en/contact')->assertSee('Write to us soon');
        $this->assertSame('Écrivez-nous vite', TextesSite::surcharges('fr')['Écrivez-nous']);

        // Refus : texte inconnu, texte à paramètres, valeur vide
        $this->postJson(route('pages-site.texte-bloc'), ['cle' => 'Texte inventé', 'langue' => 'fr', 'valeur' => 'x'])->assertStatus(422);
        $this->postJson(route('pages-site.texte-bloc'), ['cle' => ':n agences, :n2 villes', 'langue' => 'fr', 'valeur' => 'x'])->assertStatus(422);
        $this->postJson(route('pages-site.texte-bloc'), ['cle' => 'Envoyer', 'langue' => 'fr', 'valeur' => ''])->assertStatus(422);
    }

    public function test_droits(): void
    {
        $this->actingAs(tap(User::factory()->create())->assignRole('rh'));
        $this->postJson(route('pages-site.texte-bloc'), ['cle' => 'Envoyer', 'langue' => 'fr', 'valeur' => 'Valider'])->assertForbidden();
        $this->assertArrayNotHasKey('Envoyer', TextesSite::surcharges('fr'));
    }

    public function test_styles_des_elements_d_un_bloc_identifiant_garde_a_l_affichage(): void
    {
        // Repère avec identifiant (élément du bloc stylé dans l'éditeur) : enveloppe sans effet de mise en page
        $html = \App\Support\BlocsDynamiques::remplacer('<div data-acep-bloc="formulaire-contact" id="i2wf"></div>');
        $this->assertStringStartsWith('<div id="i2wf" style="display:contents">', $html);
        $this->assertStringContainsString('<form id="ct"', $html);
        // Sans identifiant : rendu inchangé (aucune enveloppe)
        $this->assertStringStartsWith('<section id="contact"', ltrim(\App\Support\BlocsDynamiques::remplacer('<div data-acep-bloc="formulaire-contact"></div>')));
    }
}
