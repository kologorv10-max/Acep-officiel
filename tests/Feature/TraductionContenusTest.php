<?php

namespace Tests\Feature;

use App\Models\PageSite;
use App\Models\QuestionFaq;
use App\Models\User;
use App\Support\PagesRemplacables;
use App\Support\TraductionContenus;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/** Version anglaise des contenus de la base (étape 6c-2) : dictionnaire, commande contenus:traduire, éditeur en anglais. */
class TraductionContenusTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_balises_sont_remises_a_leur_place(): void
    {
        $t = new TraductionContenus([
            '<1/>Être rappelé <2>vite</2>' => '<1/>Call back <2>quickly</2>',
            'Photo du siège' => 'Head office photo',
            'Appelez le {telephone}' => 'Call {telephone}',
        ]);
        $html = $t->html('<p class="a"><i class="ico" data-icon="phone"></i>Être rappelé <strong class="b">vite</strong></p>'
            .'<img src="/images/x.webp" alt="Photo du siège"><div data-acep-bloc="faq" data-theme="credit"></div><p>Appelez le {telephone}</p><p>2025</p>');

        $this->assertSame([], $t->manquants);
        $this->assertStringContainsString('<p class="a"><i class="ico" data-icon="phone"></i>Call back <strong class="b">quickly</strong></p>', $html);
        $this->assertStringContainsString('alt="Head office photo"', $html);
        $this->assertStringContainsString('<div data-acep-bloc="faq" data-theme="credit"></div>', $html);
        $this->assertStringContainsString('<p>Call {telephone}</p>', $html);
        $this->assertStringContainsString('<p>2025</p>', $html);
    }

    public function test_texte_manquant_ou_reperes_differents_laisse_le_contenu_en_francais(): void
    {
        $t = new TraductionContenus(['<1>Texte</1> en gras' => 'Bold text']);
        $this->assertNull($t->html('<p><b>Texte</b> en gras</p><p>Autre phrase</p>'));
        $this->assertArrayHasKey('Autre phrase', $t->manquants);
        $this->assertArrayHasKey('[repères différents] <1>Texte</1> en gras', $t->manquants);
        $this->assertNull($t->texte('Inconnu'));
    }

    public function test_une_page_de_l_editeur_recoit_sa_version_anglaise_avec_sa_feuille_de_style(): void
    {
        $page = (new PageSite)->forceFill(['slug' => 'essai', 'titre' => ['fr' => 'Bonjour'], 'meta_description' => ['fr' => 'Une page'],
            'html' => ['fr' => '<section><h1>Bonjour</h1></section>'], 'css' => ['fr' => '#x{color:red}'], 'publie' => true, 'publie_le' => now()->subDay()]);
        $page->save();
        $valeurs = (new TraductionContenus(['Bonjour' => 'Hello', 'Une page' => 'A page']))->pourModele($page);

        $this->assertSame('Hello', $valeurs['titre']);
        $this->assertSame('#x{color:red}', $valeurs['css']);
        $this->assertSame($valeurs['html'], $valeurs['brouillon_html']);
        $this->assertStringContainsString('<h1>Hello</h1>', $valeurs['html']);
        $this->assertNull((new TraductionContenus(['Bonjour' => 'Hello']))->pourModele($page), 'description sans traduction');
    }

    /** Le dictionnaire couvre tous les contenus de départ et les pages reprises dans l'éditeur : rien ne reste en français. */
    public function test_le_dictionnaire_couvre_tous_les_contenus_du_site(): void
    {
        $this->seed(DatabaseSeeder::class);
        foreach (array_keys(PagesRemplacables::PAGES) as $slug) {
            PageSite::reprendre($slug, publier: true);
        }
        $fichier = tempnam(sys_get_temp_dir(), 'releve');
        Artisan::call('contenus:traduire', ['--relever' => $fichier]);
        $releve = json_decode((string) file_get_contents($fichier), true);
        unlink($fichier);

        $this->assertSame([], $releve, 'Textes sans traduction dans database/data/traductions/en : '.json_encode($releve, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        Artisan::call('contenus:traduire');
        $this->get('/en/credit')->assertOk()->assertDontSee('This page is not yet available in English')->assertSee('Choose your loan');
        $this->get('/en/produits/credit-tpe')->assertOk()->assertDontSee('not yet available in English')->assertSee('Who can get a TPE or TPE+ loan?');
        $this->get('/en/faq')->assertOk()->assertSee('What are the conditions for getting a loan?');
        $this->get('/credit')->assertOk()->assertSee('Choisissez votre crédit')->assertDontSee('Choose your loan');
    }

    public function test_l_anglais_deja_ecrit_n_est_pas_ecrase_sauf_remplacer(): void
    {
        $this->seed(DatabaseSeeder::class);
        $question = QuestionFaq::query()->orderBy('id')->first();
        $question->setTranslation('question', 'en', 'Retouchée au back office')->save();

        Artisan::call('contenus:traduire');
        $this->assertSame('Retouchée au back office', $question->refresh()->getTranslation('question', 'en'));

        Artisan::call('contenus:traduire', ['--remplacer' => true]);
        $this->assertNotSame('Retouchée au back office', $question->refresh()->getTranslation('question', 'en'));
    }

    public function test_l_editeur_s_ouvre_en_anglais(): void
    {
        $this->seed(DatabaseSeeder::class);
        $page = PageSite::reprendre('credit', publier: true);
        Artisan::call('contenus:traduire');
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)->get('/admin/pages/'.$page->id.'/editeur?langue=en')->assertOk()
            ->assertSee('aria-label="Langue de la version modifiée"', false)->assertSee('/en/credit');
        $this->actingAs($admin)->get('/admin/produits/credit-tpe/editeur?langue=en')->assertOk()->assertSee('Micro-business loan (TPE and TPE+)');
        $this->actingAs($admin)->postJson('/admin/produits/'.\App\Models\Produit::where('slug', 'credit-tpe')->value('id').'/contenu',
            ['langue' => 'en', 'html' => '<section><p>Draft</p></section>', 'css' => '', 'projet' => '{}', 'publier' => false])->assertOk();
    }
}
