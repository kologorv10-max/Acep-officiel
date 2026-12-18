<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Produit;
use Database\Seeders\ActualitesDocumentsOffresSeeder;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\ProduitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pages du site public (maquette officielle v2 et pages ajoutées dans son style) : chacune répond, avec son titre et
 * le gabarit commun, sans lien vers un fichier .html de la maquette, sans script en ligne ni note de travail visible.
 */
class PagesPubliquesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([ContenusSeeder::class, ProduitSeeder::class, ActualitesDocumentsOffresSeeder::class]);
    }

    public const PAGES = [
        '/' => 'ACEP Burkina — Votre réussite a un visage',
        '/credit' => 'Crédit — ACEP Burkina',
        '/epargne' => 'Épargne — ACEP Burkina',
        '/services' => 'Services — ACEP Burkina',
        '/qui-sommes-nous' => 'Qui sommes-nous — ACEP Burkina',
        '/agences' => 'Agences — ACEP Burkina',
        '/actualites' => 'Actualités — ACEP Burkina',
        '/demande' => 'Demande et suivi — ACEP Burkina',
        '/faq' => 'Questions fréquentes — ACEP Burkina',
        '/contact' => 'Contact — ACEP Burkina',
        '/documents' => 'Documents — ACEP Burkina',
        '/recrutements' => 'Recrutements — ACEP Burkina',
        '/conditions-tarifaires' => 'Conditions tarifaires — ACEP Burkina',
        '/mentions-legales' => 'Mentions légales — ACEP Burkina',
        '/confidentialite' => 'Confidentialité — ACEP Burkina',
    ];

    /** Notes de travail interdites dans le texte visible (« Pièces à fournir » est un intitulé légitime). */
    private const NOTES = '/(?<!Pièces )à fournir|à confirmer|à compléter|à préciser|à valider|emplacement du|captcha|\[(?:Nom|Taux|Année|Date limite|Type de contrat)\]/iu';

    /** @return array<string, string> toutes les pages, fiches produits et articles compris */
    private function toutesLesPages(): array
    {
        $fiches = [];
        foreach (Produit::query()->publies()->get() as $produit) {
            $fiches['/produits/'.$produit->slug] = $produit->pourFiche()['titre'];
        }

        foreach (Article::visibles()->get() as $article) {
            $fiches['/actualites/'.$article->slug] = $article->titre.' — ACEP Burkina';
        }

        return self::PAGES + $fiches;
    }

    public function test_chaque_page_repond_avec_le_gabarit_commun(): void
    {
        foreach ($this->toutesLesPages() as $chemin => $titre) {
            $reponse = $this->get($chemin)->assertOk()
                ->assertSee('<title>'.$titre, false)
                ->assertSee('id="siteHeader"', false)
                ->assertSee('id="mobile-actions"', false)
                ->assertSee('id="cb"', false);
            $this->assertDoesNotMatchRegularExpression('/href="[a-z-]+\.html/', $reponse->getContent(), "Lien vers la maquette dans $chemin");
            $this->assertDoesNotMatchRegularExpression('/src="img\//', $reponse->getContent(), "Image relative dans $chemin");
        }
    }

    public function test_aucune_note_de_travail_visible(): void
    {
        foreach (array_keys($this->toutesLesPages()) as $chemin) {
            $texte = html_entity_decode(strip_tags(str($this->get($chemin)->getContent())->after('<body')->toString()));
            $this->assertDoesNotMatchRegularExpression(self::NOTES, $texte, "Note de travail visible dans $chemin");
        }
    }

    public function test_les_treize_fiches_produits_et_une_fiche_inconnue(): void
    {
        $this->assertSame(13, Produit::query()->publies()->count());
        // Crédit TPE et TPE+ sur une seule fiche (remarque d'ACEP, 18/12/2026)
        $this->get('/produits/credit-tpe')->assertSee('Crédit TPE et TPE+')->assertSee('15 M F')->assertSee('Quelle différence entre le Crédit TPE et le Crédit TPE+ ?');
        $this->get('/produits/credit-tpe-plus')->assertNotFound(); // sans règle de redirection (base de test) ; sur le site : 301 vers credit-tpe
        $this->get('/produits/epargne-projet')->assertSee('<option value="djigui" data-rate="3.5" data-mode="periodique" data-duree="6" selected>', false);
        $this->get('/produits/inconnu')->assertNotFound()->assertSee('Cette page n’existe pas (ou plus)')->assertSee('id="siteHeader"', false);
    }

    public function test_le_lien_actif_du_menu_suit_la_rubrique(): void
    {
        $entete = fn (string $chemin) => str($this->get($chemin)->getContent())->between('<header', '</header>')->toString();
        $this->assertStringContainsString('aria-current="page"', $entete('/epargne'));
        $this->assertStringContainsString('aria-current="page"', $entete('/produits/depot-a-terme'));
        $this->assertStringNotContainsString('aria-current="page"', $entete('/demande'));
    }

    public function test_les_menus_menent_aux_nouvelles_pages(): void
    {
        $page = $this->get('/')->getContent();
        foreach (['/produits/credit-pme', '/produits/epargne-education', '/produits/sms-banking', '/faq', '/contact', '/documents', '/recrutements', '/conditions-tarifaires', '/mentions-legales', '/confidentialite'] as $chemin) {
            $this->assertStringContainsString('href="'.url($chemin).'"', $page, "Lien vers $chemin absent de l'accueil");
        }
    }

    public function test_aucun_script_en_ligne(): void
    {
        foreach (array_keys($this->toutesLesPages()) as $chemin) {
            $this->assertDoesNotMatchRegularExpression('/<script>(?!\s*<\/script>)/', $this->get($chemin)->getContent(), "Script en ligne dans $chemin");
        }
    }
}
