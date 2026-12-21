<?php

namespace Tests\Feature;

use App\Filament\Resources\PagesSite\Pages\EditeurPage;
use App\Models\Agence;
use App\Models\PageSite;
use App\Models\QuestionFaq;
use App\Models\SectionModele;
use App\Models\User;
use App\Settings\ParametresSite;
use App\Support\BlocsDynamiques;
use App\Support\NettoyageHtml;
use Database\Seeders\ActualitesDocumentsOffresSeeder;
use Database\Seeders\ConditionTarifaireSeeder;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\ProduitSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Étape 4b : blocs reliés aux données, accordéon, sections modèles. */
class BlocsEditeurTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([RoleSeeder::class, ContenusSeeder::class, ProduitSeeder::class, ActualitesDocumentsOffresSeeder::class, ConditionTarifaireSeeder::class]);
    }

    private function avecRole(string $role): User
    {
        return tap(User::factory()->create())->assignRole($role);
    }

    public function test_chaque_bloc_a_son_partiel_et_s_affiche(): void
    {
        foreach (array_keys(BlocsDynamiques::definitions()) as $type) {
            $this->assertFileExists(resource_path('views/partials/blocs/'.$type.'.blade.php'), $type);
            // Vidéo : rien tant qu'aucune adresse n'est donnée (test_bloc_video)
            $options = match ($type) {
                'video' => ['adresse' => 'https://youtu.be/dQw4w9WgXcQ'],
                // Section partagée : rien sans section existante (SectionsPartageesTest)
                'section' => ['section' => (string) SectionModele::create(['nom' => 'Bas de page', 'partage' => true, 'html' => '<section><p>Partagée</p></section>'])->id],
                default => [],
            };
            $this->assertNotSame('', trim(BlocsDynamiques::rendre($type, $options)), 'Bloc vide : '.$type);
        }
        $this->assertSame('', BlocsDynamiques::rendre('inconnu'));
    }

    public function test_bloc_reseaux_sociaux(): void
    {
        $parametres = app(ParametresSite::class);
        $parametres->facebook = 'https://web.facebook.com/ACEPBurkina';
        $parametres->linkedin = null;
        $parametres->save();

        $html = BlocsDynamiques::rendre('reseaux');
        $this->assertStringContainsString('href="https://web.facebook.com/ACEPBurkina"', $html);
        $this->assertStringContainsString('aria-label="WhatsApp"', $html);
        // Réseau sans adresse : absent
        $this->assertStringNotContainsString('LinkedIn', $html);
        // Présentation « Icônes et noms »
        $this->assertStringContainsString('Facebook</a>', BlocsDynamiques::rendre('reseaux', ['style' => 'noms']));
    }

    public function test_bloc_video(): void
    {
        // Rien sans adresse, ni avec une adresse non reconnue
        $this->assertSame('', trim(BlocsDynamiques::rendre('video')));
        $this->assertSame('', trim(BlocsDynamiques::rendre('video', ['adresse' => 'https://exemple.com/film.mp4'])));

        // YouTube (toutes les formes d'adresse) : cadre neutre, lecteur youtube-nocookie chargé au clic seulement
        foreach (['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10', 'https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube.com/embed/dQw4w9WgXcQ'] as $adresse) {
            $html = BlocsDynamiques::rendre('video', ['adresse' => $adresse, 'titre' => 'Notre agence <b>Ouaga</b>']);
            $this->assertStringContainsString('data-video="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?', $html, $adresse);
            $this->assertStringNotContainsString('<iframe', $html);
            $this->assertStringContainsString('Notre agence Ouaga', $html);
            $this->assertStringNotContainsString('<b>', $html);
        }

        // Vimeo, sans suivi
        $html = BlocsDynamiques::rendre('video', ['adresse' => 'https://vimeo.com/76979871']);
        $this->assertStringContainsString('https://player.vimeo.com/video/76979871?autoplay=1&amp;dnt=1', $html);
        $this->assertStringContainsString('Vimeo', $html);
    }

    public function test_partage_fil_ariane_onglets_compteur_et_encadre(): void
    {
        $page = PageSite::create(['slug' => 'campagne-tabaski', 'titre' => ['fr' => 'Campagne Tabaski', 'en' => 'Tabaski campaign']]);
        $html = '<section><div class="wrap"><div data-acep-bloc="fil-ariane"></div><h1>Campagne</h1>'
            .'<div data-tabs class="mt-6"><div role="tablist" class="flex"><button type="button" role="tab" data-tab="onglet-1"><span>Conditions</span></button><button type="button" role="tab" data-tab="onglet-2"><span>Pièces</span></button></div>'
            .'<div data-panel="onglet-1" role="tabpanel"><p>Être client.</p></div><div data-panel="onglet-2" role="tabpanel"><p>CNIB.</p></div></div>'
            .'<div data-compteur><p><span data-compteur-valeur="17">17</span><span data-compteur-suffixe>agences</span></p></div>'
            .'<div data-alerte role="note" class="border-amber-500 bg-amber-50"><p>Offre limitée.</p></div>'
            .'<div data-acep-bloc="partage" data-style="noms"></div></div></section>';
        $page->enregistrerBrouillon('fr', $html, '', []);
        $page->publier('fr');

        // Le nettoyage garde ce que lisent les scripts du site (onglets, compteur) et l'accessibilité
        $enregistre = $page->getTranslation('html', 'fr');
        foreach (['data-tabs', 'role="tablist"', 'data-tab="onglet-2"', 'role="tabpanel"', 'data-panel="onglet-2"', 'data-compteur-valeur="17"', 'role="note"'] as $attendu) {
            $this->assertStringContainsString($attendu, $enregistre, $attendu);
        }

        $reponse = $this->get('/campagne-tabaski')->assertOk();
        $adresse = url('/campagne-tabaski');
        // Partage : liens simples, sans script des réseaux ; titre de la page dans WhatsApp et l'e-mail
        $reponse->assertSee('https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($adresse), false)
            ->assertSee('https://wa.me/?text='.rawurlencode('Campagne Tabaski '.$adresse), false)
            ->assertSee('data-copier-lien="'.$adresse.'"', false)
            ->assertSee('Partager cette page')
            ->assertDontSee('connect.facebook.net', false);
        // Fil d'Ariane : Accueil › titre de la page
        $reponse->assertSee('aria-label="Fil d’Ariane"', false)->assertSee('<li aria-current="page" class="font-medium text-ink">Campagne Tabaski</li>', false);

        // En anglais : textes traduits
        $page->enregistrerBrouillon('en', str_replace('Campagne', 'Campaign', $html), '', []);
        $page->publier('en');
        $this->get('/en/campagne-tabaski')->assertOk()->assertSee('Share this page')->assertSee('Copy link')->assertSee('aria-label="Breadcrumb"', false)->assertSee('Tabaski campaign');

        // Présentation « icônes » : nom du réseau en aria-label
        $this->assertStringContainsString('aria-label="Partager sur LinkedIn"', BlocsDynamiques::rendre('partage'));
    }

    public function test_options_des_blocs(): void
    {
        $credit = BlocsDynamiques::rendre('produits', ['rubrique' => 'credit']);
        $this->assertStringContainsString('/produits/credit-tpe', $credit);
        $this->assertStringNotContainsString('/produits/epargne-education', $credit);
        // Option inconnue : valeur par défaut (toutes les rubriques)
        $tout = BlocsDynamiques::rendre('produits', ['rubrique' => '<script>']);
        $this->assertStringContainsString('/produits/epargne-education', $tout);
        $this->assertStringNotContainsString('<script>', $tout);

        $ville = Agence::publiees()->first()->ville;
        $agences = BlocsDynamiques::rendre('agences', ['ville' => $ville]);
        $this->assertSame(Agence::publiees()->where('ville', $ville)->count(), substr_count($agences, '>'.'Itinéraire vers') + substr_count($agences, '</i>Itinéraire</a>'));

        $theme = QuestionFaq::publiees()->first()->theme;
        $faq = BlocsDynamiques::rendre('faq', ['theme' => $theme, 'nombre' => 'tout']);
        $this->assertSame(QuestionFaq::publiees()->where('theme', $theme)->count(), substr_count($faq, 'data-acc '));
        $this->assertLessThanOrEqual(5, substr_count(BlocsDynamiques::rendre('faq'), 'data-acc '));

        $this->assertSame(3, substr_count(BlocsDynamiques::rendre('actualites', ['nombre' => '3']), '<article'));
    }

    public function test_page_publiee_avec_blocs_et_mise_a_jour_automatique(): void
    {
        $page = PageSite::create(['slug' => 'nos-offres', 'titre' => ['fr' => 'Nos offres']]);
        $page->enregistrerBrouillon('fr', '<section><div class="wrap"><h1>Nos offres</h1><div data-acep-bloc="produits" data-rubrique="epargne"></div><div data-acep-bloc="chiffres"></div></div></section>', '', []);
        $page->publier('fr');
        // Le repère seul est enregistré
        $this->assertStringContainsString('<div data-acep-bloc="produits" data-rubrique="epargne"></div>', $page->getTranslation('html', 'fr'));

        $this->get('/nos-offres')->assertOk()->assertSee('/produits/epargne-education', false)->assertDontSee('data-acep-bloc', false)->assertSee('+100 Mds');

        // Une donnée modifiée au back office apparaît d'elle-même
        $parametres = app(ParametresSite::class);
        $parametres->milliards_decaisses = 300;
        $parametres->save();
        $this->get('/nos-offres')->assertSee('+300 Mds');
        $this->get('/qui-sommes-nous')->assertSee('+300 Mds');
    }

    public function test_apercu_d_un_bloc_dans_l_editeur(): void
    {
        // Non connecté : vers la connexion du back office (JSON : 401)
        $this->get(route('pages-site.apercu-bloc', ['type' => 'produits']))->assertRedirect(route('filament.admin.auth.login'));
        $this->postJson(route('sections-modeles.enregistrer'), ['nom' => 'X', 'html' => 'x'])->assertUnauthorized();
        $this->actingAs($this->avecRole('rh'))->get(route('pages-site.apercu-bloc', ['type' => 'produits']))->assertForbidden();
        $this->actingAs($this->avecRole('communication'));
        $this->get(route('pages-site.apercu-bloc', ['type' => 'produits', 'options' => ['rubrique' => 'services']]))
            ->assertOk()->assertSee('/produits/sms-banking', false)->assertDontSee('/produits/credit-tpe', false);
        $this->get(route('pages-site.apercu-bloc', ['type' => 'inconnu']))->assertNotFound();
    }

    public function test_accordeon_remis_en_etat_au_nettoyage(): void
    {
        $html = NettoyageHtml::html('<div data-acc data-open="true"><button class="acc-btn" aria-expanded="false">Q</button><div class="acc-panel"><div><p>R</p></div></div></div><div data-acc data-open="oui"><button class="acc-btn">Q2</button></div>');
        $this->assertStringContainsString('data-open="true"><button class="acc-btn" aria-expanded="true" type="button"', $html);
        $this->assertStringContainsString('data-open="false"><button class="acc-btn" type="button" aria-expanded="false"', $html);
    }

    public function test_sections_modeles(): void
    {
        $this->actingAs($this->avecRole('rh'));
        $this->postJson(route('sections-modeles.enregistrer'), ['nom' => 'X', 'html' => '<section></section>'])->assertForbidden();
        $this->get('/admin/sections-modeles')->assertForbidden();

        $this->actingAs($this->avecRole('communication'));
        $this->postJson(route('sections-modeles.enregistrer'), ['nom' => '', 'html' => '<section></section>'])->assertUnprocessable();
        $this->postJson(route('sections-modeles.enregistrer'), [
            'nom' => 'Appel à l’action crédit', 'html' => '<section id="ia1"><h2 onclick="alert(1)">Besoin d’un crédit ?</h2><script>alert(2)</script></section>', 'css' => '#ia1{padding:2rem}',
        ])->assertOk()->assertJsonPath('bloc.nom', 'Appel à l’action crédit');
        $section = SectionModele::firstOrFail();
        $this->assertStringNotContainsString('onclick', $section->html);
        $this->assertStringNotContainsString('<script', $section->html);
        $this->assertStringStartsWith('<style>#ia1{padding:2rem}</style><section', $section->pourEditeur()['contenu']);

        // Proposée dans l'éditeur, liste et renommage au back office
        $page = PageSite::create(['slug' => 'essai', 'titre' => ['fr' => 'Essai']]);
        $config = Livewire::test(EditeurPage::class, ['record' => $page->id])->instance()->configurationEditeur();
        $this->assertSame('Appel à l’action crédit', $config['sectionsModeles'][0]['nom']);
        $this->assertArrayHasKey('produits', $config['blocsDynamiques']);
        $this->assertSame('section', $config['sectionsModeles'][0]['genre']);
        $this->assertTrue($config['pageEntiere']);
        $this->assertArrayHasKey('/agences', $config['pagesSite']);

        // Modèle de page entière (fenêtre « Modèles », onglet Mes modèles) ; genre inconnu refusé
        $this->postJson(route('sections-modeles.enregistrer'), ['nom' => 'Page campagne', 'genre' => 'page', 'html' => '<section><h2>Campagne</h2></section><section><p>Suite</p></section>'])
            ->assertOk()->assertJsonPath('bloc.genre', 'page')->assertJsonPath('message', fn ($m) => str_contains($m, 'Modèle de page'));
        $this->postJson(route('sections-modeles.enregistrer'), ['nom' => 'Y', 'genre' => 'site', 'html' => '<p>y</p>'])->assertUnprocessable();
        $this->assertSame('page', SectionModele::where('nom', 'Page campagne')->value('genre'));
        $this->get('/admin/sections-modeles')->assertOk()->assertSee('Appel à l’action crédit');
    }
}
