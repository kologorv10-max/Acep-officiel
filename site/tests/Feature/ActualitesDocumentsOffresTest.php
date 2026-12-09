<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Documents\Pages\CreateDocument;
use App\Filament\Resources\OffresEmploi\Pages\EditOffreEmploi;
use App\Models\Article;
use App\Models\Document;
use App\Models\OffreEmploi;
use App\Models\User;
use App\Support\HtmlSur;
use Database\Seeders\ActualitesDocumentsOffresSeeder;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\ProduitSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/** Étape 3c : actualités, documents à télécharger, offres d'emploi (site public et écrans du back office). */
class ActualitesDocumentsOffresTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([RoleSeeder::class, ContenusSeeder::class, ProduitSeeder::class, ActualitesDocumentsOffresSeeder::class]);
    }

    private function avecRole(string $role): User
    {
        return tap(User::factory()->create())->assignRole($role);
    }

    private function article(array $valeurs = []): Article
    {
        return Article::create($valeurs + [
            'slug' => 'essai', 'categorie' => 'engagement', 'titre' => ['fr' => 'Article d’essai'],
            'contenu' => ['fr' => '<p>Texte</p>'], 'publie' => true, 'publie_le' => now()->subDay(),
        ]);
    }

    public function test_donnees_de_depart_et_seeder_rejouable(): void
    {
        $this->assertSame([6, 3, 3], [Article::count(), Document::count(), OffreEmploi::count()]);
        Article::where('slug', 'don-de-sang')->first()->update(['titre' => 'Titre modifié']);
        $this->seed(ActualitesDocumentsOffresSeeder::class);
        $this->assertSame([6, 3, 3], [Article::count(), Document::count(), OffreEmploi::count()]);
        $this->assertSame('Titre modifié', Article::where('slug', 'don-de-sang')->first()->titre);
        foreach (Document::all() as $document) {
            $this->assertTrue($document->fichierPresent(), $document->slug);
            $this->assertGreaterThan(0, $document->taille);
        }
    }

    public function test_liste_des_actualites_une_filtre_et_pagination(): void
    {
        $this->get('/actualites')->assertOk()
            ->assertSeeInOrder(['À la une', 'Dîner gala des 10 ans', 'Toutes les actualités', 'Don de sang'])
            ->assertSee('href="'.url('/actualites/diner-gala-10-ans').'"', false)
            ->assertDontSee('aria-label="Pagination"', false);

        // Filtre : seulement la catégorie, sans la une
        $filtre = $this->get('/actualites?categorie=produits-et-services')->assertOk()
            ->assertSee('Paiement via Mobile Money')->assertDontSee('Don de sang en aide')->assertDontSee('À la une');
        $this->assertMatchesRegularExpression('/categorie=produits-et-services#liste"\s+aria-current="page"/', $filtre->getContent());
        $this->get('/actualites?categorie=inconnue')->assertOk()->assertSee('À la une');

        // Plus de 12 actualités : pagination, la une n'est pas répétée
        foreach (range(1, 12) as $n) {
            $this->article(['slug' => "essai-$n", 'publie_le' => now()->subYears(5)->addDays($n)]);
        }
        $this->get('/actualites')->assertSee('aria-label="Pagination"', false)->assertSee('?page=2', false);
        $page2 = $this->get('/actualites?page=2')->assertOk()->assertDontSee('À la une');
        // 6 + 12 actualités, moins la une : 12 en page 1, 5 en page 2
        $this->assertSame(5, substr_count($page2->getContent(), '<article '));
        $this->assertStringNotContainsString('diner-gala-10-ans"', $page2->getContent());
    }

    public function test_article_programme_ou_depublie_invisible(): void
    {
        $this->article(['slug' => 'futur', 'publie_le' => now()->addDay()]);
        $this->article(['slug' => 'brouillon', 'publie' => false]);
        $this->get('/actualites/futur')->assertNotFound();
        $this->get('/actualites/brouillon')->assertNotFound();
        $this->get('/actualites')->assertDontSee('/actualites/futur')->assertDontSee('/actualites/brouillon');
        $this->get('/actualites/diner-gala-10-ans')->assertOk()
            ->assertSee('Salle des banquets')->assertSee('Autres actualités');
    }

    public function test_le_texte_riche_est_nettoye(): void
    {
        $sale = '<p onclick="x()">Bonjour <script>alert(1)</script><a href="javascript:alert(1)">lien</a> '
            .'<a href="https://exemple.bf" target="_blank">site</a><iframe src="x"></iframe><img src=x onerror=y></p>';
        $propre = HtmlSur::nettoyer($sale);
        $this->assertSame('<p>Bonjour <a>lien</a> <a href="https://exemple.bf" rel="noopener">site</a></p>', $propre);

        $this->article(['contenu' => ['fr' => $sale]]);
        $this->get('/actualites/essai')->assertOk()->assertDontSee('alert(1)', false)->assertDontSee('onclick', false);
    }

    public function test_telechargement_compte_sauf_robots_et_personnel(): void
    {
        $document = Document::where('slug', 'depliant-nos-offres')->first();
        $this->get('/documents')->assertSee($document->url())->assertSee('PDF, 921 Ko');

        $this->withHeader('User-Agent', 'Mozilla/5.0')->get($document->url())
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Robots-Tag', 'noindex');
        $this->withHeader('User-Agent', 'Googlebot/2.1')->get($document->url())->assertOk();
        $this->actingAs($this->avecRole('communication'))->withHeader('User-Agent', 'Mozilla/5.0')->get($document->url())->assertOk();
        $this->assertSame(1, $document->fresh()->telechargements);
        $this->assertSame(0, Activity::where('subject_type', Document::class)->where('event', 'updated')->count());

        $document->update(['publie' => false]);
        $this->get($document->url())->assertNotFound();
        $this->get('/documents')->assertDontSee($document->titre);
    }

    public function test_document_sans_fichier_annonce_bientot(): void
    {
        Document::where('slug', 'fiche-epargne-mbeog-neere')->first()->update(['fichier' => null]);
        Storage::disk('local')->assertMissing('documents/fiche-epargne-mbeog-neere.pdf');
        $this->get('/documents')->assertSee('Bientôt disponible');
        $this->get('/documents/fiche-epargne-mbeog-neere/telecharger')->assertNotFound();
    }

    public function test_offres_ouvertes_puis_fermees(): void
    {
        $this->get('/recrutements')->assertSee('Aucune offre n’est ouverte')->assertSee('Gestionnaires de portefeuille')
            ->assertSee('Clôturé')->assertDontSee('Postes ouverts');

        OffreEmploi::create([
            'slug' => 'agent-de-credit', 'titre' => ['fr' => 'Agent de crédit'], 'nombre_postes' => 3,
            'type_contrat' => 'cdi', 'lieu' => ['fr' => 'Bobo-Dioulasso'], 'description' => ['fr' => '<p>Missions</p>'],
            'publie_le' => today(), 'date_limite' => today(), 'publie' => true,
        ]);
        $this->get('/recrutements')->assertSee('Postes ouverts')->assertSee('Agent de crédit')->assertSee('3 postes')
            ->assertSee('Bobo-Dioulasso')->assertSee('<option value="agent-de-credit"', false);
        $this->get('/qui-sommes-nous')->assertSee('Agent de crédit');
        $this->get('/recrutements/agent-de-credit')->assertOk()->assertSee('Missions')
            ->assertSee('<option value="agent-de-credit" selected', false);

        // Close le lendemain de la date limite, sans intervention
        $this->travel(1)->days();
        $this->assertFalse(OffreEmploi::where('slug', 'agent-de-credit')->first()->estOuverte());
        $this->get('/recrutements')->assertDontSee('Postes ouverts')->assertDontSee('<option value="agent-de-credit"', false);
        $this->get('/recrutements/agent-de-credit')->assertOk()->assertSee('Ce recrutement est clôturé');

        // Une offre sans description n'a pas de page
        $this->get('/recrutements/gestionnaires-de-portefeuille-2023')->assertNotFound();
    }

    public function test_droits_des_ecrans(): void
    {
        $attendus = [
            'general' => [200, 200, 200], 'communication' => [200, 200, 403], 'rh' => [403, 403, 200],
            'technique' => [403, 403, 403], 'reclamations' => [403, 403, 403],
        ];
        foreach ($attendus as $role => [$actualites, $documents, $offres]) {
            $utilisateur = $this->avecRole($role);
            $this->actingAs($utilisateur)->get('/admin/actualites')->assertStatus($actualites);
            $this->actingAs($utilisateur)->get('/admin/documents')->assertStatus($documents);
            $this->actingAs($utilisateur)->get('/admin/offres-emploi')->assertStatus($offres);
        }
    }

    public function test_creation_d_une_actualite_au_back_office(): void
    {
        $this->actingAs($this->avecRole('communication'));
        Livewire::test(CreateArticle::class)
            ->fillForm([
                'titre' => 'Ouverture d’une agence', 'slug' => 'ouverture-agence', 'categorie' => 'vie-de-linstitution',
                'resume' => 'Une nouvelle agence.', 'publie_le' => now()->subMinute()->format('Y-m-d H:i'),
            ])
            ->call('create')->assertHasNoFormErrors()
            // Comme WordPress : brouillon, puis l'éditeur s'ouvre pour écrire le texte
            ->assertRedirect(\App\Filament\Resources\Articles\ArticleResource::getUrl('editeur', ['record' => Article::where('slug', 'ouverture-agence')->value('id')]));
        $article = Article::where('slug', 'ouverture-agence')->first();
        $this->get('/actualites/ouverture-agence')->assertNotFound();

        // Texte écrit dans l'éditeur, puis « Publier » (texte d'exemple refusé d'abord)
        $envoi = fn (string $html, bool $publier) => $this->postJson(route('articles.enregistrer', $article->id), [
            'langue' => 'fr', 'html' => $html, 'css' => '', 'projet' => '{}', 'publier' => $publier,
        ]);
        $envoi('<p>Votre texte ici.</p>', true)->assertStatus(422)->assertJson(['publie' => false]);
        $this->get('/actualites/ouverture-agence')->assertNotFound();
        $envoi('<p>Nous ouvrons une <strong>agence</strong>.</p><script>alert(1)</script>', true)->assertOk();

        $this->get('/actualites/ouverture-agence')->assertOk()->assertSee('<strong>agence</strong>', false)->assertDontSee('alert(1)', false);
        $this->assertSame(1, $article->refresh()->versions()->count());
        $this->assertSame(1, Activity::whereMorphedTo('subject', $article)->where('event', 'created')->count());
    }

    public function test_depot_d_un_document_au_back_office(): void
    {
        $this->actingAs($this->avecRole('communication'));
        Livewire::test(CreateDocument::class)
            ->fillForm([
                'titre' => 'Rapport annuel', 'slug' => 'rapport-annuel', 'categorie' => 'Rapport',
                'icone' => 'file-text', 'publie' => true,
                'fichier' => UploadedFile::fake()->createWithContent('rapport.pdf', '%PDF-1.4'.str_repeat(' ', 300 * 1024 - 8)),
            ])
            ->call('create')->assertHasNoFormErrors();

        $document = Document::where('slug', 'rapport-annuel')->first();
        $this->assertTrue($document->fichierPresent());
        $this->assertSame(4, $document->ordre);
        $this->assertSame(300 * 1024, $document->taille);
        $this->get('/documents')->assertSee('Rapport annuel')->assertSee('PDF, 300 Ko');

        // Suppression : le fichier part avec le document
        $chemin = $document->fichier;
        $document->delete();
        Storage::disk('local')->assertMissing($chemin);
    }

    public function test_cloture_d_une_offre_par_les_ressources_humaines(): void
    {
        $offre = OffreEmploi::create([
            'slug' => 'caissier', 'titre' => ['fr' => 'Caissier'], 'nombre_postes' => 1,
            'publie_le' => today(), 'publie' => true,
        ]);
        $this->actingAs($this->avecRole('rh'));
        Livewire::test(EditOffreEmploi::class, ['record' => $offre->getRouteKey()])
            ->fillForm(['cloturee' => true])->call('save')->assertHasNoFormErrors();

        $this->assertFalse($offre->fresh()->estOuverte());
        $this->get('/recrutements')->assertDontSee('Postes ouverts');
    }
}
