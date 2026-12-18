<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ImageSite;
use App\Models\Produit;
use App\Models\User;
use Database\Seeders\ActualitesDocumentsOffresSeeder;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\PhotosSiteSeeder;
use Database\Seeders\ProduitSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** En-tête des fiches et des actualités affiché et modifiable dans l'éditeur visuel (10/12/2026, comme Elementor). */
class EnTeteEditeurTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([RoleSeeder::class, ContenusSeeder::class, ProduitSeeder::class, ActualitesDocumentsOffresSeeder::class, PhotosSiteSeeder::class]);
        $this->actingAs(tap(User::factory()->create())->assignRole('communication'));
    }

    private function envoyer(string $route, int $id, array $champs)
    {
        return $this->postJson(route($route, $id), ['langue' => 'fr', 'html' => '<p>Texte.</p>', 'css' => '', 'projet' => '{}', 'publier' => false, 'champs' => $champs]);
    }

    public function test_en_tete_marque_seulement_dans_l_editeur(): void
    {
        $fiche = Produit::where('slug', 'credit-tpe')->firstOrFail();
        $edition = view('produits.en-tete', ['p' => $fiche->pourFiche(), 'edition' => true])->render();
        foreach (['nom', 'sous_titre', 'montant_prefixe', 'montant', 'badge'] as $champ) {
            $this->assertStringContainsString('data-champ="'.$champ.'"', $edition);
        }
        $this->assertStringContainsString('data-champ-image="image"', $edition);
        $this->assertStringContainsString('data-champ="titre"', view('actualites.en-tete', ['article' => Article::firstOrFail(), 'edition' => true])->render());
        // Site public : aucun marqueur
        $this->get('/produits/credit-tpe')->assertOk()->assertDontSee('data-champ', false);
        $this->get('/actualites/don-de-sang')->assertOk()->assertDontSee('data-champ', false);
    }

    public function test_champs_de_la_fiche_enregistres_depuis_l_editeur(): void
    {
        $fiche = Produit::where('slug', 'credit-tpe')->firstOrFail();
        $autre = ImageSite::query()->whereKeyNot((int) $fiche->image_id)->firstOrFail();

        $this->envoyer('produits.enregistrer', $fiche->id, ['sous_titre' => 'Stock et boutique', 'badge' => 'Sans apport', 'image' => (string) $autre->id, 'inconnu' => 'x'])->assertOk();
        $fiche->refresh();
        $this->assertSame(['Stock et boutique', 'Sans apport', $autre->id], [$fiche->sous_titre, $fiche->badge, $fiche->image_id]);
        $this->assertSame([], $fiche->getTranslations('image_alt'));   // texte alternatif de l'ancienne image retiré
        $this->get('/produits/credit-tpe')->assertSee('Stock et boutique')->assertSee('Sans apport');

        // Nom vide refusé, image inconnue refusée
        $this->envoyer('produits.enregistrer', $fiche->id, ['nom' => ' '])->assertStatus(422);
        $this->envoyer('produits.enregistrer', $fiche->id, ['image' => '999999'])->assertStatus(422);
        $this->assertSame('Crédit TPE et TPE+', $fiche->refresh()->nom);
    }

    public function test_champs_de_l_actualite_et_droits(): void
    {
        $article = Article::where('slug', 'don-de-sang')->firstOrFail();
        $this->envoyer('articles.enregistrer', $article->id, ['titre' => 'Une journée de don de sang', 'chapo' => 'Plus de cent donneurs.'])->assertOk();
        $this->get('/actualites/don-de-sang')->assertSee('Une journée de don de sang')->assertSee('Plus de cent donneurs.');

        $this->actingAs(tap(User::factory()->create())->assignRole('rh'));
        $this->envoyer('articles.enregistrer', $article->id, ['titre' => 'Piraté'])->assertForbidden();
        $this->assertSame('Une journée de don de sang', $article->refresh()->titre);
    }
}
