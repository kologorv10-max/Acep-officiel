<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Articles\Pages\EditeurArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\Resources\Produits\Pages\EditeurProduit;
use App\Filament\Resources\Produits\Pages\ListProduits;
use App\Filament\Resources\Produits\ProduitResource;
use App\Models\Article;
use App\Models\ImageSite;
use App\Models\Produit;
use App\Models\User;
use App\Models\VersionContenu;
use App\Settings\ParametresSite;
use App\Support\ContenusEditeur;
use Database\Seeders\ActualitesDocumentsOffresSeeder;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\ProduitSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Étape 4d : actualités et fiches produits écrites dans l'éditeur visuel, comme les articles de WordPress. */
class ContenusEditeurTest extends TestCase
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
        return tap(User::factory()->create(['actif' => true]))->assignRole($role);
    }

    /** Texte visible du contenu principal. */
    private function texte(string $chemin): string
    {
        $html = $this->get($chemin)->assertOk()->getContent();
        $main = substr($html, strpos($html, '<main id="main">'), strrpos($html, '</main>') - strpos($html, '<main id="main">'));
        $main = (string) preg_replace('/<(script|style)\b.*?<\/\1>/s', '', $main);

        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('>', '> ', $main)), ENT_QUOTES | ENT_HTML5)));
    }

    private function envoyer(string $route, int $id, string $html, bool $publier)
    {
        return $this->postJson(route($route, $id), ['langue' => 'fr', 'html' => $html, 'css' => '', 'projet' => '{}', 'publier' => $publier]);
    }

    public function test_les_fiches_et_actualites_passees_dans_l_editeur_gardent_le_meme_contenu(): void
    {
        $chemins = [
            ...Produit::publies()->get()->map(fn (Produit $p) => '/produits/'.$p->slug),
            ...Article::visibles()->get()->map(fn (Article $a) => '/actualites/'.$a->slug),
        ];
        $avant = collect($chemins)->mapWithKeys(fn ($c) => [$c => $this->texte($c)]);

        $this->assertSame(['produits' => 11, 'articles' => 6], ContenusEditeur::convertirTout());
        $this->assertSame(['produits' => 0, 'articles' => 0], ContenusEditeur::convertirTout(), 'rejouable');

        foreach ($chemins as $chemin) {
            $this->assertSame($avant[$chemin], $this->texte($chemin), $chemin);
        }

        // Corps d'une fiche : simulateur en bloc (le tiroir « Être rappelé » remplace le formulaire du bas, maquette définitive), coordonnées en jetons, ni Blade ni formulaire
        $fiche = Produit::where('slug', 'credit-tpe')->first();
        $this->assertStringContainsString('data-acep-bloc="simulateur-fiche" data-produit="credit-tpe"', $fiche->contenu);
        $this->assertStringNotContainsString('data-acep-bloc="rappel"', $fiche->contenu);
        $this->assertStringContainsString('{telephone}', $fiche->contenu);
        foreach (['{{', '@bloc', '<form', '<input', '<!--', app(ParametresSite::class)->telephone] as $interdit) {
            $this->assertStringNotContainsString($interdit, $fiche->contenu, $interdit);
        }
        $this->assertSame($fiche->contenu, $fiche->brouillon_html);
        // Photo de public/images reliée à la photo d'origine de la médiathèque
        $this->assertSame('images/'.$fiche->image, $fiche->imageSite->origine);
        $this->assertContains('Fiche : '.$fiche->nom, $fiche->imageSite->pagesUtilisatrices());
        $this->assertContains($fiche->image_id, ImageSite::idsUtilisees());
    }

    public function test_un_reglage_de_la_fiche_change_le_bloc_simulateur(): void
    {
        ContenusEditeur::convertirTout();
        Produit::where('slug', 'credit-tpe')->update(['montant_simulation' => 2500000]);

        $this->get('/produits/credit-tpe')->assertOk()->assertSee('value="2500000"', false);
    }

    public function test_brouillon_publication_historique_et_restauration(): void
    {
        ContenusEditeur::convertirTout();
        $this->actingAs($this->avecRole('communication'));
        $article = Article::where('slug', 'don-de-sang')->first();
        $avant = $article->contenu;

        // Brouillon : rien ne change en ligne ; aperçu réservé au back office
        $this->envoyer('articles.enregistrer', $article->id, '<p>Texte revu par la communication.</p>', false)->assertOk()->assertJson(['publie' => false]);
        $this->get('/actualites/don-de-sang')->assertDontSee('Texte revu par la communication.');
        $this->get(route('articles.apercu', [$article->id, 'fr']))->assertOk()->assertSee('Texte revu par la communication.')->assertSee('noindex', false);
        $this->assertTrue($article->refresh()->brouillonEnAttente('fr'));

        // Publication : en ligne, une version gardée ; un titre principal dans le texte est signalé
        $this->envoyer('articles.enregistrer', $article->id, '<h1>Titre</h1><p>Texte revu par la communication.</p>', true)
            ->assertOk()->assertJsonPath('avertissements.0', 'Le titre principal est déjà en haut de la page : utilisez des intertitres dans le texte.');
        $this->get('/actualites/don-de-sang')->assertSee('Texte revu par la communication.');
        // Un point de brouillon (« Enregistrer ») et une publication
        $this->assertSame(1, VersionContenu::where('type', 'publication')->count());
        $this->assertSame(1, VersionContenu::where('type', 'brouillon')->count());

        // Historique : reprise de la version dans le brouillon, à republier
        $article->refresh();
        $article->setTranslation('brouillon_html', 'fr', '<p>Autre essai.</p>')->save();
        $article->restaurer($article->versions()->first());
        $this->assertStringContainsString('Texte revu par la communication.', $article->refresh()->brouillon_html);
        $this->assertNotSame($avant, $article->contenu);
    }

    public function test_reglages_dans_une_fenetre_de_l_editeur(): void
    {
        ContenusEditeur::convertirTout();
        $this->actingAs($this->avecRole('communication'));
        $article = Article::where('slug', 'don-de-sang')->first();
        Livewire::test(EditeurArticle::class, ['record' => $article->id])
            ->mountAction('reglages')->assertActionMounted('reglages')
            ->assertSchemaStateSet(['titre' => $article->titre], 'mountedActionSchema0')
            ->setActionData(['titre' => 'Don de sang : merci à tous'])
            ->callMountedAction()->assertHasNoActionErrors();
        $this->assertSame('Don de sang : merci à tous', $article->refresh()->titre);

        $produit = Produit::where('publie', true)->first();
        Livewire::test(EditeurProduit::class, ['record' => $produit->slug])
            ->mountAction('reglages')->assertActionMounted('reglages')
            ->assertSchemaStateSet(['nom' => $produit->nom], 'mountedActionSchema0')
            ->setActionData(['nom' => 'Nom revu'])
            ->callMountedAction()->assertHasNoActionErrors();
        $this->assertSame('Nom revu', $produit->refresh()->nom);
    }

    public function test_publication_refusee_d_une_fiche_en_ligne_la_laisse_inchangee(): void
    {
        ContenusEditeur::convertirTout();
        $this->actingAs($this->avecRole('general'));
        $fiche = Produit::where('slug', 'cautions')->first();

        $this->envoyer('produits.enregistrer', $fiche->id, '<p>Votre texte ici.</p><img src="/images/x.webp">', true)
            ->assertStatus(422)->assertJsonCount(2, 'problemes');
        $this->assertSame($fiche->contenu, $fiche->refresh()->contenu);
        $this->get('/produits/cautions')->assertOk()->assertDontSee('Votre texte ici.');
    }

    public function test_droits_de_l_editeur(): void
    {
        ContenusEditeur::convertirTout();
        $article = Article::first();
        $fiche = Produit::first();

        $this->get(route('articles.apercu', [$article->id, 'fr']))->assertRedirect();
        foreach (['rh' => 403, 'technique' => 403, 'communication' => 200, 'general' => 200] as $role => $statut) {
            $this->actingAs($this->avecRole($role));
            $this->envoyer('articles.enregistrer', $article->id, '<p>Essai.</p>', false)->assertStatus($statut);
            $this->envoyer('produits.enregistrer', $fiche->id, '<p>Essai.</p>', false)->assertStatus($statut);
            $this->get(ArticleResource::getUrl('editeur', ['record' => $article]))->assertStatus($statut);
            $this->get(ProduitResource::getUrl('editeur', ['record' => $fiche]))->assertStatus($statut);
        }
    }

    public function test_l_editeur_s_ouvre_avec_le_contenu_et_ses_reglages(): void
    {
        ContenusEditeur::convertirTout();
        $this->actingAs($this->avecRole('communication'));

        $article = Livewire::test(EditeurArticle::class, ['record' => Article::first()->id])->instance();
        $config = $article->configurationEditeur();
        $this->assertSame(['textes', 'images', 'mise'], $config['familles']);
        $this->assertStringContainsString('texte-riche', $config['classeCadre']);
        $this->assertSame(route('articles.enregistrer', Article::first()->id), $config['enregistrement']);
        $this->assertNotEmpty($config['html']);

        $fiche = Livewire::test(EditeurProduit::class, ['record' => 'credit-tpe'])->instance();
        $this->assertNull($fiche->configurationEditeur()['familles']);
        $this->assertStringContainsString('simulateur-fiche', $fiche->configurationEditeur()['html']);
        $this->assertSame('En ligne', $fiche->barreEditeur()['etat']);
    }

    public function test_corbeille_restauration_et_purge(): void
    {
        ContenusEditeur::convertirTout();
        $this->actingAs($this->avecRole('general'));
        $fiche = Produit::where('slug', 'mobile-money')->first();
        $fiche->publier('fr');
        $this->assertSame(1, $fiche->versions()->count());

        $fiche->delete();
        $this->get('/produits/mobile-money')->assertNotFound();
        $this->assertStringNotContainsString('/produits/mobile-money', $this->get('/')->getContent());
        Livewire::test(ListProduits::class, ['activeTab' => 'corbeille'])->assertCanSeeTableRecords([$fiche]);
        Livewire::test(ListProduits::class)->assertCanNotSeeTableRecords([$fiche]);
        // Éditeur d'un élément à la corbeille : retour à la liste (onglet Corbeille)
        Livewire::test(EditeurProduit::class, ['record' => 'mobile-money'])->assertRedirect(ProduitResource::getUrl('index', ['tab' => 'corbeille']));

        $fiche->restore();
        $this->app->forgetScopedInstances();
        $this->get('/produits/mobile-money')->assertOk();

        // Purge après 30 jours : la fiche et ses versions
        $fiche->delete();
        Produit::withTrashed()->whereKey($fiche->id)->update(['deleted_at' => now()->subDays(31)]);
        $this->artisan('model:prune', ['--model' => [Produit::class]])->assertSuccessful();
        $this->assertNull(Produit::withTrashed()->find($fiche->id));
        $this->assertSame(0, VersionContenu::where('contenu_type', $fiche->getMorphClass())->where('contenu_id', $fiche->id)->count());
    }

    public function test_liste_des_actualites_a_onglets(): void
    {
        $this->actingAs($this->avecRole('communication'));
        $brouillon = Article::first();
        $brouillon->update(['publie' => false]);

        Livewire::test(ListArticles::class, ['activeTab' => 'brouillons'])->assertCanSeeTableRecords([$brouillon])
            ->assertCanNotSeeTableRecords(Article::where('publie', true)->get());
        Livewire::test(ListArticles::class)->assertSee('Modifier avec l’éditeur')->assertSee('— Brouillon');
    }
}
