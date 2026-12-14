<?php

namespace Tests\Feature;

use App\Filament\Resources\PagesSite\Pages\ListPagesSite;
use App\Models\PageSite;
use App\Models\User;
use App\Settings\ParametresSite;
use App\Support\PagesRemplacables;
use Database\Seeders\ActualitesDocumentsOffresSeeder;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\ProduitSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Étape 4c : pages du code reprises dans l'éditeur visuel, à la même adresse. */
class ReprisePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([RoleSeeder::class, ContenusSeeder::class, ProduitSeeder::class, ActualitesDocumentsOffresSeeder::class]);
    }

    /** Texte visible du contenu principal (sans balises, scripts ni espaces en trop). */
    private function texte(string $chemin): string
    {
        $html = $this->get($chemin)->assertOk()->getContent();
        $main = substr($html, strpos($html, '<main id="main">'), strrpos($html, '</main>') - strpos($html, '<main id="main">'));
        $main = (string) preg_replace('/<(script|style)\b.*?<\/\1>/s', '', $main);

        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('>', '> ', $main)), ENT_QUOTES | ENT_HTML5)));
    }

    public function test_chaque_page_reprise_puis_publiee_garde_le_meme_contenu(): void
    {
        foreach (PagesRemplacables::PAGES as $slug => [$chemin]) {
            $avant = $this->texte($chemin);
            $avantHtml = $this->get($chemin)->getContent();

            $page = PageSite::reprendre($slug);
            $brouillon = $page->getTranslation('brouillon_html', 'fr');
            $this->assertNotSame('', $brouillon, $slug);
            // Ni code Blade, ni formulaire (champs : blocs), ni commentaire ; valeurs des Paramètres en jetons
            foreach (['{{', '@bloc', '@jeton', '<form', '<input', '<select', '<!--', 'http://localhost'] as $interdit) {
                $this->assertStringNotContainsString($interdit, $brouillon, "{$slug} : {$interdit}");
            }
            $this->assertStringNotContainsString(app(ParametresSite::class)->telephone, $brouillon, $slug);

            // Brouillon : le gabarit reste servi
            $this->assertSame($avant, $this->texte($chemin), $slug);

            $page->publier('fr');
            $apres = $this->get($chemin)->assertOk()->getContent();
            $this->assertStringContainsString('class="page-editeur"', $apres, $slug);
            $this->assertSame($avant, $this->texte($chemin), "Contenu différent après reprise : {$slug}");
            // Même titre, même description, même lien actif du menu
            foreach (['/<title>.*?<\/title>/s', '/<meta name="description"[^>]*>/', '/aria-current="page"[^>]*>[^<]*/'] as $motif) {
                preg_match($motif, $avantHtml, $a);
                preg_match($motif, $apres, $b);
                $this->assertSame($a[0] ?? null, $b[0] ?? null, "{$slug} : {$motif}");
            }
            $this->assertSame(str_contains($avantHtml, 'leaflet.min.js'), str_contains($apres, 'leaflet.min.js'), $slug.' : Leaflet');
        }
        $this->assertSame([], PagesRemplacables::aReprendre());
    }

    public function test_jetons_et_blocs_suivent_le_back_office(): void
    {
        PageSite::reprendre('contact', publier: true);
        $brouillon = PageSite::where('slug', 'contact')->first()->getTranslation('html', 'fr');
        $this->assertStringContainsString('href="{telephone_lien}"', $brouillon);
        $this->assertStringContainsString('data-acep-bloc="formulaire-contact"', $brouillon);

        $parametres = app(ParametresSite::class);
        $parametres->telephone = '+226 25 00 00 01';
        $parametres->save();
        $this->get('/contact')->assertSee('+226 25 00 00 01')->assertSee('tel:+22625000001', false)->assertDontSee('{telephone', false);
    }

    public function test_adresses_et_depublication(): void
    {
        $accueil = PageSite::reprendre('accueil', publier: true);
        $this->assertSame(url('/'), $accueil->url());
        $this->get('/accueil')->assertRedirect('/')->assertStatus(301);
        $this->get('/')->assertSee('class="page-editeur"', false);

        // Dépubliée : l'accueil du code revient ; à la corbeille aussi
        $accueil->update(['publie' => false]);
        $this->get('/')->assertOk()->assertDontSee('class="page-editeur"', false);
        $accueil->update(['publie' => true]);
        $accueil->delete();
        $this->get('/')->assertOk()->assertDontSee('class="page-editeur"', false);
        $this->assertArrayHasKey('accueil', PagesRemplacables::aReprendre());

        // Reprise d'une page à la corbeille : restaurée, brouillon refait
        $this->assertSame($accueil->id, PageSite::reprendre('accueil')->id);
        $this->assertFalse(PageSite::find($accueil->id)->trashed());

        // Déjà reprise : inchangée sans « remplacer »
        $page = PageSite::reprendre('faq');
        $page->setTranslation('brouillon_html', 'fr', '<p>Modifiée</p>')->save();
        $this->assertSame('<p>Modifiée</p>', PageSite::reprendre('faq')->getTranslation('brouillon_html', 'fr'));
        $this->assertNotSame('<p>Modifiée</p>', PageSite::reprendre('faq', remplacer: true)->getTranslation('brouillon_html', 'fr'));

        // L'adresse d'une page du code reste refusée à la création d'une page
        $this->assertTrue(PageSite::adresseOccupee('credit'));
    }

    public function test_reprise_au_back_office_et_en_ligne_de_commande(): void
    {
        $this->actingAs(tap(User::factory()->create())->assignRole('communication'));
        Livewire::test(ListPagesSite::class)
            ->callAction('reprendre', ['page' => 'credit'])
            ->assertRedirect(route('filament.admin.resources.pages.editeur', PageSite::where('slug', 'credit')->first()));
        $this->assertFalse(PageSite::where('slug', 'credit')->first()->publie);

        $this->artisan('pages:reprendre', ['pages' => ['epargne', 'inconnue'], '--publier' => true])->assertExitCode(1);
        $this->artisan('pages:reprendre', ['pages' => ['epargne'], '--publier' => true])->assertSuccessful();
        $this->assertTrue(PageSite::where('slug', 'epargne')->first()->estEnLigne());
        // Toutes les pages ; « --publier » ne met en ligne que les pages reprises par la commande (Crédit, déjà dans
        // l'éditeur, garde son brouillon non publié)
        $this->artisan('pages:reprendre', ['--publier' => true])->assertSuccessful();
        $this->assertSame(count(PagesRemplacables::PAGES) - 1, PageSite::publiees()->count());
        $this->assertFalse(PageSite::where('slug', 'credit')->first()->publie);
    }
}
