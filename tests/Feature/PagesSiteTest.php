<?php

namespace Tests\Feature;

use App\Filament\Resources\ImagesSite\Pages\ListImagesSite;
use App\Filament\Resources\PagesSite\Pages\CreatePageSite;
use App\Filament\Resources\PagesSite\Pages\EditeurPage;
use App\Filament\Resources\PagesSite\Pages\ListPagesSite;
use App\Models\ImageSite;
use App\Models\PageSite;
use App\Models\User;
use App\Support\NettoyageHtml;
use App\Support\Pictogrammes;
use App\Support\VerificationPage;
use Database\Seeders\PhotosSiteSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Étape 4a : pages construites avec l'éditeur visuel GrapesJS, médiathèque, corbeille, versions. */
class PagesSiteTest extends TestCase
{
    use RefreshDatabase;

    private const HTML_PROPRE = '<section class="py-10"><div class="wrap"><h1>Nos engagements</h1><p>ACEP accompagne les entreprises.</p><a href="/credit">Voir le crédit</a></div></section>';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
    }

    private function avecRole(string $role): User
    {
        return tap(User::factory()->create())->assignRole($role);
    }

    private function page(array $valeurs = []): PageSite
    {
        return PageSite::create($valeurs + ['slug' => 'nos-engagements', 'titre' => ['fr' => 'Nos engagements']]);
    }

    private function envoyer(PageSite $page, string $html, bool $publier = false)
    {
        return $this->postJson(route('pages-site.enregistrer', $page), [
            'langue' => 'fr', 'html' => $html, 'css' => '#x{color:red}', 'projet' => json_encode(['pages' => []]), 'publier' => $publier,
        ]);
    }

    public function test_acces_par_role(): void
    {
        $page = $this->page();
        foreach (['general', 'communication'] as $role) {
            $this->actingAs($this->avecRole($role));
            $this->get('/admin/pages')->assertOk();
            $this->get('/admin/mediatheque')->assertOk();
            $this->get(route('filament.admin.resources.pages.editeur', $page))->assertOk()->assertSee('Publier');
        }
        foreach (['rh', 'reclamations', 'technique'] as $role) {
            $this->actingAs($this->avecRole($role));
            $this->get('/admin/pages')->assertForbidden();
            $this->get('/admin/mediatheque')->assertForbidden();
            $this->envoyer($page, self::HTML_PROPRE)->assertForbidden();
        }
    }

    public function test_brouillon_puis_publication_et_versions(): void
    {
        $this->actingAs($auteur = $this->avecRole('communication'));
        $page = $this->page();

        $this->envoyer($page, self::HTML_PROPRE)->assertOk()->assertJson(['publie' => false]);
        $this->get('/nos-engagements')->assertNotFound();
        $this->get(route('pages-site.apercu', [$page, 'fr']))->assertOk()->assertSee('Nos engagements')->assertSee('noindex', false);

        $this->envoyer($page, self::HTML_PROPRE, true)->assertOk()->assertJson(['publie' => true]);
        $page->refresh();
        $this->assertTrue($page->estEnLigne());
        // Un point de brouillon (premier « Enregistrer »), puis la publication
        $this->assertSame(1, $page->versions()->where('type', 'publication')->count());
        $this->assertSame(1, $page->versions()->where('type', 'brouillon')->count());
        $this->assertSame($auteur->id, $page->versions()->first()->user_id);
        $this->get('/nos-engagements')->assertOk()->assertSee('ACEP accompagne les entreprises.')
            ->assertSee('id="p-nos-engagements"', false)->assertDontSee('noindex', false);

        // Nouveau brouillon : la version en ligne ne change pas tant qu'on ne publie pas
        $this->envoyer($page, str_replace('entreprises', 'familles', self::HTML_PROPRE))->assertOk();
        $this->get('/nos-engagements')->assertSee('les entreprises.')->assertDontSee('les familles.');
        $this->assertTrue($page->refresh()->brouillonEnAttente('fr'));

        // Reprise d'une version publiée dans le brouillon
        $page->restaurer($page->versions()->where('type', 'publication')->first());
        $this->assertStringContainsString('entreprises', $page->refresh()->getTranslation('brouillon_html', 'fr'));
    }

    public function test_points_de_brouillon_et_reglages_dans_l_editeur(): void
    {
        $this->actingAs($this->avecRole('communication'));
        $page = $this->page();

        // « Enregistrer » garde un point daté ; même contenu : pas de doublon ; enregistrement automatique : rien
        $this->envoyer($page, self::HTML_PROPRE)->assertOk();
        $this->envoyer($page, self::HTML_PROPRE)->assertOk();
        $this->postJson(route('pages-site.enregistrer', $page), ['langue' => 'fr', 'html' => '<p>Autre texte</p>', 'css' => '', 'projet' => '{}', 'auto' => true])->assertOk();
        $this->assertSame(1, $page->versions()->count());
        $point = $page->versions()->first();
        $this->assertSame('brouillon', $point->type);
        $this->assertStringContainsString('Brouillon enregistré', $point->libelle());

        // Historique : le point est proposé et se reprend dans le brouillon
        Livewire::test(EditeurPage::class, ['record' => $page->id])
            ->callAction('versions', ['version' => $point->id])->assertHasNoActionErrors();
        $this->assertStringContainsString('Nos engagements', $page->refresh()->getTranslation('brouillon_html', 'fr'));

        // Réglages dans une fenêtre de l'éditeur
        Livewire::test(EditeurPage::class, ['record' => $page->id])
            ->assertActionVisible('reglages')->assertActionEnabled('reglages')->mountAction('reglages')->assertActionMounted('reglages')
            ->assertSchemaStateSet(['titre' => 'Nos engagements'], 'mountedActionSchema0')
            ->setActionData(['titre' => 'Nos engagements renouvelés', 'meta_description' => 'Résumé.'])
            ->callMountedAction()->assertHasNoActionErrors();
        $page->refresh();
        $this->assertSame('Nos engagements renouvelés', $page->titre);
        $this->assertSame('nos-engagements', $page->slug);
        $this->assertSame('Résumé.', $page->meta_description);
    }

    public function test_publication_refusee_si_texte_d_exemple_ou_image_sans_description(): void
    {
        $this->actingAs($this->avecRole('general'));
        $page = $this->page();

        $reponse = $this->envoyer($page, '<section><div class="wrap"><h1>Titre de la page</h1><img src="/images/epargne-800.webp"><a href="#">Lien</a></div></section>', true);
        $reponse->assertStatus(422)->assertJsonCount(3, 'problemes');
        $this->assertFalse($page->refresh()->estEnLigne());
        // Le brouillon est tout de même gardé
        $this->assertStringContainsString('Titre de la page', $page->getTranslation('brouillon_html', 'fr'));

        // Image décorative (alt vide) admise ; plusieurs h1 = simple avertissement
        $this->envoyer($page, '<h1>Un</h1><h1>Deux</h1><img src="/images/epargne-800.webp" alt="">', true)
            ->assertOk()->assertJsonCount(1, 'avertissements');
    }

    public function test_nettoyage_du_html(): void
    {
        $sale = '<p onclick="alert(1)">Texte</p><script>alert(2)</script><iframe src="https://x"></iframe><a href="javascript:alert(3)">x</a>'
            .'<img src="data:text/html;base64,AAAA" alt="a"><button>Ok</button><a href="'.url('/credit').'">Crédit</a>';
        $propre = NettoyageHtml::html($sale);
        $this->assertStringNotContainsString('onclick', $propre);
        $this->assertStringNotContainsString('<script', $propre);
        $this->assertStringNotContainsString('<iframe', $propre);
        $this->assertStringNotContainsString('javascript:', $propre);
        $this->assertStringNotContainsString('data:text/html', $propre);
        $this->assertStringContainsString('type="button"', $propre);
        $this->assertStringContainsString('href="/credit"', $propre);
        $this->assertStringContainsString('src="/images/epargne-800.webp"', NettoyageHtml::html('<img src="'.url('/images/epargne-800.webp').'" alt="">'));
        $this->assertSame('p{background:url(/images/x.webp)}', NettoyageHtml::css('p{background:url('.url('/images/x.webp').')}'));
        $this->assertStringNotContainsString('@import', NettoyageHtml::css('@import url(x.css); p{color:red}'));
    }

    public function test_adresse_reservee_ou_occupee_refusee(): void
    {
        $this->actingAs($this->avecRole('general'));
        $this->assertTrue(PageSite::adresseOccupee('credit'));
        $this->assertTrue(PageSite::adresseOccupee('admin'));
        $this->assertFalse(PageSite::adresseOccupee('nos-engagements'));

        Livewire::test(CreatePageSite::class)
            ->fillForm(['titre' => 'Crédit', 'slug' => 'credit'])
            ->call('create')->assertHasFormErrors(['slug']);

        Livewire::test(CreatePageSite::class)
            ->fillForm(['titre' => 'Nos engagements', 'slug' => 'nos-engagements'])
            ->call('create')->assertHasNoFormErrors()
            ->assertRedirect(route('filament.admin.resources.pages.editeur', PageSite::first()));
        $this->assertNotNull(PageSite::first()->user_id);
    }

    public function test_corbeille(): void
    {
        $this->actingAs($this->avecRole('general'));
        $page = $this->page();
        $this->envoyer($page, self::HTML_PROPRE, true)->assertOk();

        Livewire::test(ListPagesSite::class)->callTableAction('corbeille', $page);
        $this->assertSoftDeleted($page);
        $this->get('/nos-engagements')->assertNotFound();
        $this->envoyer($page, self::HTML_PROPRE)->assertNotFound();
        // L'éditeur renvoie vers l'onglet Corbeille
        Livewire::test(EditeurPage::class, ['record' => $page->id])->assertRedirect();

        Livewire::test(ListPagesSite::class, ['activeTab' => 'corbeille'])->callTableAction('restaurer', $page);
        $this->assertNotSoftDeleted($page);
        $this->get('/nos-engagements')->assertOk();

        // Suppression définitive au bout de 30 jours (model:prune)
        $page->delete();
        PageSite::withTrashed()->whereKey($page->id)->update(['deleted_at' => now()->subDays(31)]);
        $this->artisan('model:prune', ['--model' => [PageSite::class]]);
        $this->assertNull(PageSite::withTrashed()->find($page->id));
    }

    public function test_publication_programmee(): void
    {
        $this->actingAs($this->avecRole('general'));
        $page = $this->page();
        $this->envoyer($page, self::HTML_PROPRE, true)->assertOk();
        $page->update(['publie_le' => now()->addDay()]);
        $this->get('/nos-engagements')->assertNotFound();
        $this->travel(2)->days();
        $this->get('/nos-engagements')->assertOk();
    }

    public function test_mediatheque_envoi_et_pages_utilisatrices(): void
    {
        $this->actingAs($this->avecRole('communication'));
        $reponse = $this->post(route('mediatheque.envoi'), ['files' => [UploadedFile::fake()->image('agence.jpg', 1200, 800)]], ['Accept' => 'application/json']);
        $reponse->assertOk()->assertJsonPath('data.0.name', 'agence.jpg');
        $image = ImageSite::firstOrFail();
        $this->assertStringContainsString('/storage/', $image->adresse());

        $page = $this->page();
        $this->assertSame([], $image->pagesUtilisatrices());
        $this->envoyer($page, '<img src="'.$image->adresse().'" alt="Agence">')->assertOk();
        $this->assertSame(['Nos engagements'], $image->pagesUtilisatrices());
        $this->assertContains($image->id, ImageSite::idsUtilisees());

        // Fichier qui n'est pas une image : refusé
        $this->post(route('mediatheque.envoi'), ['files' => [UploadedFile::fake()->create('note.pdf', 10, 'application/pdf')]], ['Accept' => 'application/json'])
            ->assertUnprocessable();

        Livewire::test(ListImagesSite::class)->assertCanSeeTableRecords([$image]);
    }

    public function test_photos_d_origine_importees_sans_logos(): void
    {
        $this->seed(PhotosSiteSeeder::class);
        $nombre = ImageSite::count();
        $this->assertGreaterThan(20, $nombre);
        $this->assertSame(0, ImageSite::where('origine', 'like', '%logo%')->orWhere('origine', 'like', '%signature%')->count());
        $photo = ImageSite::where('origine', 'images/photos-577-scaled.webp')->firstOrFail();
        $this->assertSame('Célébration des 10 ans d’ACEP Burkina', $photo->description);
        $this->assertFileExists(public_path($photo->origine));

        $photo->update(['description' => 'Texte modifié']);
        $this->seed(PhotosSiteSeeder::class);
        $this->assertSame($nombre, ImageSite::count());
        $this->assertSame('Texte modifié', $photo->refresh()->description);
    }

    /** Pictogrammes illustrés : un nom français par fichier, importés dans la médiathèque (onglet à part), transmis à l'éditeur. */
    public function test_pictogrammes_du_site(): void
    {
        $fichiers = collect(glob(public_path('images/pictos/*.webp')))->map(fn ($f) => basename($f, '.webp'))->sort()->values()->all();
        $this->assertSame($fichiers, collect(array_keys(Pictogrammes::LISTE))->sort()->values()->all());

        $this->seed(PhotosSiteSeeder::class);
        $pictos = ImageSite::where('origine', 'like', 'images/pictos/%')->get();
        $this->assertCount(27, $pictos);
        $this->assertSame('Pictogramme : Épargne', $pictos->firstWhere('origine', 'images/pictos/epargne.webp')->description);
        $this->seed(PhotosSiteSeeder::class);
        $this->assertSame(27, ImageSite::where('origine', 'like', 'images/pictos/%')->count());
        // Bibliothèque de l'éditeur : photos d'abord (la première sert de photo d'exemple aux blocs), pictogrammes à la fin
        $bibliotheque = ImageSite::bibliothequeEditeur('fr');
        $this->assertStringNotContainsString('/pictos/', $bibliotheque[0]['src']);
        $this->assertStringContainsString('/pictos/', end($bibliotheque)['src']);

        $this->actingAs($this->avecRole('communication'));
        Livewire::test(ListImagesSite::class, ['activeTab' => 'pictogrammes'])->assertCanSeeTableRecords($pictos)
            ->assertCanNotSeeTableRecords(ImageSite::where('origine', 'not like', 'images/pictos/%')->get());
        Livewire::test(ListImagesSite::class, ['activeTab' => 'origine'])->assertCanNotSeeTableRecords($pictos);

        $page = PageSite::create(['slug' => 'essai-pictos', 'titre' => ['fr' => 'Essai']]);
        $config = Livewire::test(EditeurPage::class, ['record' => $page->id])->instance()->configurationEditeur();
        $this->assertCount(27, $config['pictos']);
        $this->assertContains(['cle' => 'epargne', 'nom' => 'Épargne', 'src' => '/images/pictos/epargne.webp'], $config['pictos']);
    }

    /** Chaque phrase d'exemple des blocs (blocs.js) bloque la publication tant qu'elle n'est pas remplacée. */
    public function test_textes_d_exemple_conformes_aux_blocs(): void
    {
        // Apostrophes échappées (\') dans les chaînes simples, telles quelles dans les gabarits `…`
        $blocs = str_replace("\\'", "'", file_get_contents(resource_path('js/editeur-pages/blocs.js')));
        foreach (VerificationPage::TEXTES_EXEMPLE as $texte) {
            $this->assertStringContainsString($texte, $blocs, $texte);
        }
        // Textes entre deux balises, sur une ligne (les dessins SVG des vignettes s'étendent sur plusieurs lignes)
        preg_match_all('/>([^<>`$\n]{3,})</u', $blocs, $textes);
        $exemples = collect($textes[1])->map(fn ($t) => trim($t))->filter()->unique();
        foreach ($exemples as $texte) {
            $this->assertContains($texte, VerificationPage::TEXTES_EXEMPLE, 'Phrase d’exemple de blocs.js absente de TEXTES_EXEMPLE : '.$texte);
        }
    }
}
