<?php

namespace Tests\Feature;

use App\Models\PageSite;
use App\Support\ClesTraduction;
use App\Support\TextesSite;
use Database\Seeders\ActualitesDocumentsOffresSeeder;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\ProduitSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Étape 6c : site bilingue (français à la racine, anglais sous /en), interface traduite, bandeau des contenus non traduits. */
class BilinguismeTest extends TestCase
{
    use RefreshDatabase;

    /** Pages publiques (adresse française) contrôlées dans les deux langues. */
    private const PAGES = ['/', '/credit', '/epargne', '/services', '/qui-sommes-nous', '/agences', '/actualites', '/demande', '/faq',
        '/contact', '/documents', '/recrutements', '/conditions-tarifaires', '/mentions-legales', '/confidentialite', '/produits/credit-tpe', '/actualites/don-de-sang'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, ContenusSeeder::class, ProduitSeeder::class, ActualitesDocumentsOffresSeeder::class]);
    }

    private function page(string $adresse)
    {
        $this->app->forgetScopedInstances();

        return $this->get($adresse)->assertOk();
    }

    public function test_chaque_page_existe_en_anglais_avec_interface_traduite(): void
    {
        foreach (self::PAGES as $chemin) {
            $en = '/en'.($chemin === '/' ? '' : $chemin);
            $page = $this->page($en)->assertSee('<html lang="en">', false)
                ->assertSee('<link rel="alternate" hreflang="fr" href="'.rtrim(config('app.url'), '/').$chemin.'" />', false)
                ->assertSee('<link rel="alternate" hreflang="en" href="'.rtrim(config('app.url'), '/').$en.'" />', false)
                ->assertSee('Request a call back')->assertSee('Track my request')->assertSee('Head office:');
            $html = $page->getContent();
            // Interface (en-tête, pied) sans texte français ; le contenu (pages, FAQ…) se traduit à part (étape 6c-2)
            $interface = str($html)->betweenFirst('<header', '</header>').str($html)->betweenFirst('<footer', '</footer>');
            foreach (['Être rappelé', 'Suivre ma demande', 'Qui sommes-nous', 'Mentions légales', 'Agences</'] as $francais) {
                $this->assertStringNotContainsString($francais, $interface, "$en : « $francais »");
            }
            // Liens du site restés en anglais ; back office et fichiers jamais préfixés
            $this->assertStringContainsString('href="'.rtrim(config('app.url'), '/').'/en/agences"', $html, $en);
            $this->assertStringNotContainsString('/en/build/', $html, $en);
            $this->assertStringNotContainsString('/en/images/', $html, $en);

            $this->page($chemin)->assertSee('<html lang="fr">', false)->assertSee('Être rappelé')->assertDontSee('not yet available in English');
        }
        // Adresse inconnue sous /en : page d'erreur en anglais
        $this->get('/en/page-inconnue')->assertNotFound()->assertSee('<html lang="en">', false)->assertSee('This page does not exist');
    }

    public function test_selecteur_de_langue_meme_page_et_meme_requete(): void
    {
        $this->page('/actualites?categorie=engagement')
            ->assertSee('href="'.rtrim(config('app.url'), '/').'/en/actualites?categorie=engagement" hreflang="en" lang="en" data-lang="en"', false)
            ->assertSee('aria-current="true" class="grid h-8 min-w-8 place-items-center rounded-full bg-white px-2 text-brand', false);
        $this->page('/en')->assertSee('href="'.rtrim(config('app.url'), '/').'/" hreflang="fr" lang="fr" data-lang="fr"', false);
    }

    public function test_toutes_les_cles_sont_traduites_et_la_liste_des_scripts_est_a_jour(): void
    {
        $this->assertSame([], ClesTraduction::manquantes(), 'Textes sans traduction dans lang/en.json');

        // Liste des textes des scripts = celle que relève outils/textes-scripts.cjs
        $js = file_get_contents(resource_path('js/maquette/site.js'));
        preg_match_all("/traduire\\('((?:[^'\\\\]|\\\\.)*)'/", $js, $appels);
        preg_match('/const SUG = (\[.*?\])\.map/s', $js, $sug);
        preg_match_all("/'((?:[^'\\\\]|\\\\.)*)'/", $sug[1], $sujets);
        $attendu = array_unique([...array_map(fn ($c) => str_replace("\\'", "'", $c), $appels[1]), ...$sujets[1]]);
        $scripts = ClesTraduction::scripts();
        sort($attendu);
        sort($scripts);
        $this->assertSame($attendu, $scripts, 'Relancer node outils/textes-scripts.cjs');
    }

    public function test_textes_des_scripts_envoyes_seulement_en_anglais(): void
    {
        $donnees = fn (string $page) => json_decode(str($this->page($page)->getContent())->betweenFirst('<script type="application/json" id="acep-donnees">', '</script>')->toString(), true);
        $this->assertSame([], $donnees('/')['traductions']);
        $this->assertSame(url('/faq'), $donnees('/')['liens']['faq']);

        $en = $donnees('/en');
        $this->assertSame('Step :n of :total', $en['traductions']['Étape :n sur :total']);
        $this->assertSame(rtrim(config('app.url'), '/').'/en/faq', $en['liens']['faq']);
    }

    public function test_formulaires_et_suivi_en_anglais(): void
    {
        Notification::fake();
        $this->postJson('/en/formulaires/contact', ['nom' => '', 'telephone' => '12', 'message' => 'Hello there, any news?'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nom.0', 'This field is required.')
            ->assertJsonPath('errors.telephone.0', 'Invalid number (e.g. +226 70 00 00 00).')
            ->assertJsonPath('errors.consentement.0', 'We need your consent to process your request.');

        $depot = $this->postJson('/en/formulaires/contact', ['nom' => 'Awa', 'telephone' => '70123456', 'message' => 'Hello there, any news?', 'consentement' => '1'])
            ->assertCreated();
        $this->assertMatchesRegularExpression('/^\d{1,2} [A-Z][a-z]+ \d{4} at \d{2}:\d{2}$/', $depot->json('enregistre_le'));

        $this->postJson('/en/formulaires/suivi', ['numero' => $depot->json('numero'), 'telephone' => '70123456'])->assertOk()
            ->assertJsonPath('type', 'Contact message')->assertJsonPath('statut', 'Received')->assertJsonPath('etapes.1.libelle', 'Being handled');
        $this->postJson('/en/formulaires/suivi', ['numero' => $depot->json('numero'), 'telephone' => '70000000'])->assertNotFound()
            ->assertJsonPath('message', 'No file matches this reference and phone number. Check what you entered or call us.');

        // Les formulaires des pages anglaises envoient vers les adresses anglaises
        $this->page('/en/contact')->assertSee('action="'.rtrim(config('app.url'), '/').'/en/formulaires/contact"', false);
    }

    public function test_contenu_sans_version_anglaise_bandeau_et_texte_francais(): void
    {
        $page = PageSite::create(['slug' => 'campagne', 'titre' => ['fr' => 'Campagne']]);
        $page->enregistrerBrouillon('fr', '<section><p>Texte de la campagne</p></section>', '', []);
        $page->publier('fr');
        $this->page('/en/campagne')->assertSee('This page is not yet available in English')->assertSee('Texte de la campagne')
            ->assertSee('class="page-editeur" id="p-campagne" lang="fr"', false);

        $page->enregistrerBrouillon('en', '<section><p>Campaign text</p></section>', '', []);
        $page->publier('en');
        $this->page('/en/campagne')->assertDontSee('not yet available in English')->assertSee('Campaign text')->assertDontSee('Texte de la campagne');
        $this->page('/campagne')->assertSee('Texte de la campagne')->assertDontSee('Campaign text');

        // Fiche produit dont le texte n'est pas traduit : bandeau aussi
        $this->page('/en/produits/credit-tpe')->assertSee('This page is not yet available in English');
    }

    public function test_menus_horaires_et_textes_du_site_en_anglais(): void
    {
        $this->page('/en')->assertSee('aria-label="Savings"', false)->assertSee('Micro-business loan (TPE and TPE+)')->assertSee('Mon – Fri · 7:30 – 16:30')->assertSee('Get your documents ready');
        $this->page('/')->assertSee('Lun – ven · 7h30 – 16h30');

        // Texte modifié au back office en anglais seulement
        TextesSite::modifier('Être rappelé', 'Être rappelé', 'Call me back');
        $this->page('/en')->assertSee('Call me back')->assertDontSee('Request a call back');
        $this->page('/')->assertSee('Être rappelé');
        $ligne = TextesSite::catalogue()->firstWhere('cle', 'Être rappelé');
        $this->assertSame(['Call me back', 'Request a call back', true], [$ligne['en'], $ligne['en_origine'], $ligne['en_modifie']]);
        TextesSite::modifier('Être rappelé', null, null);
        $this->page('/en')->assertSee('Request a call back');
    }
}
