<?php

namespace Tests\Feature;

use App\Filament\Resources\Produits\Pages\CreateProduit;
use App\Filament\Resources\Produits\Pages\EditProduit;
use App\Models\ImageSite;
use App\Models\Produit;
use App\Models\User;
use App\Support\Icones;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\ProduitSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/** Étape 3b : fiches produits en base, écran Produits et services, sous-menus de l'en-tête. */
class ProduitsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, ContenusSeeder::class, ProduitSeeder::class]);
    }

    private function communication(): User
    {
        return tap(User::factory()->create())->assignRole('communication');
    }

    private function entete(string $chemin = '/'): string
    {
        return str($this->get($chemin)->getContent())->between('<header', '</header>')->toString();
    }

    public function test_le_seeder_est_rejouable_et_ne_touche_pas_une_fiche_modifiee(): void
    {
        Produit::where('slug', 'credit-pme')->first()->update(['nom' => 'Crédit PME modifié']);
        $this->seed(ProduitSeeder::class);
        $this->assertSame(11, Produit::count());
        $this->assertSame('Crédit PME modifié', Produit::where('slug', 'credit-pme')->first()->nom);
    }

    public function test_droits_de_l_ecran(): void
    {
        foreach (['general' => 200, 'communication' => 200, 'technique' => 403, 'rh' => 403, 'reclamations' => 403] as $role => $statut) {
            $this->actingAs(tap(User::factory()->create())->assignRole($role))->get('/admin/produits')->assertStatus($statut);
        }
    }

    public function test_une_fiche_modifiee_au_back_office_est_visible_et_journalisee(): void
    {
        $this->actingAs($this->communication());
        $produit = Produit::where('slug', 'credit-pme')->first();

        Livewire::test(EditProduit::class, ['record' => $produit->getRouteKey()])
            ->fillForm(['sous_titre' => 'Équipement · Trésorerie · Marchés publics', 'accroche_menu' => 'Jusqu’à 100 millions'])
            ->call('save')->assertHasNoFormErrors();

        $this->get('/produits/credit-pme')->assertOk()->assertSee('Équipement · Trésorerie · Marchés publics');
        $this->assertStringContainsString('Jusqu’à 100 millions', $this->entete());
        $this->assertTrue(Activity::where('subject_type', Produit::class)->where('subject_id', $produit->id)->exists());
    }

    public function test_une_fiche_depubliee_sort_du_site_et_des_menus(): void
    {
        Produit::where('slug', 'mobile-money')->update(['publie' => false]);
        $this->get('/produits/mobile-money')->assertNotFound();
        $this->assertStringNotContainsString('/produits/mobile-money', $this->entete());
        $this->assertStringContainsString('/produits/sms-banking', $this->entete());
    }

    public function test_une_fiche_creee_apparait_dans_le_menu_de_sa_rubrique(): void
    {
        $this->actingAs($this->communication());

        $photo = ImageSite::create(['origine' => 'images/agriculteur.jpg']);
        Livewire::test(CreateProduit::class)->fillForm([
            'nom' => 'Crédit Agricole Campagne', 'slug' => 'credit-campagne', 'rubrique' => 'credit', 'icone' => 'sprout',
            'sous_titre' => 'Intrants · Récolte', 'badge' => 'Saisonnier', 'image_id' => $photo->id,
            'description' => 'Financez votre campagne agricole.', 'nom_menu' => 'Crédit campagne', 'accroche_menu' => 'Intrants, récolte',
            'pour_qui' => ['titre' => 'Pour qui ?', 'icone' => 'users', 'elements' => [['icone' => 'sprout', 'libelle' => 'Agriculteurs']]],
            'pour_quoi' => ['titre' => 'Pour quoi ?', 'icone' => 'target', 'elements' => [['icone' => 'coins', 'libelle' => 'Intrants']]],
        ])->call('create')->assertHasNoFormErrors()
            // Comme WordPress : la fiche est créée en brouillon et l'éditeur s'ouvre sur son corps (d'après les champs)
            ->assertRedirect(\App\Filament\Resources\Produits\ProduitResource::getUrl('editeur', ['record' => 'credit-campagne']));

        $fiche = Produit::where('slug', 'credit-campagne')->first();
        $this->assertFalse($fiche->publie);
        $this->assertStringContainsString('Agriculteurs', $fiche->brouillon_html);
        $this->get('/produits/credit-campagne')->assertNotFound();
        $this->assertStringNotContainsString('Crédit campagne', $this->entete());

        // « Publier » dans l'éditeur
        $this->postJson(route('produits.enregistrer', $fiche->id), [
            'langue' => 'fr', 'html' => $fiche->brouillon_html, 'css' => '', 'projet' => '{}', 'publier' => true,
        ])->assertOk()->assertJson(['publie' => true]);

        $this->get('/produits/credit-campagne')->assertOk()->assertSee('Crédit Agricole Campagne')->assertSee('Agriculteurs');
        // DonneesSite est mémorisé pour la requête (scoped) : le client de test garde la même application
        $this->app->forgetScopedInstances();
        $this->assertStringContainsString('Crédit campagne', $this->entete());
        $this->assertSame((int) Produit::where('slug', '!=', 'credit-campagne')->max('ordre') + 1, Produit::where('slug', 'credit-campagne')->first()->ordre);
    }

    public function test_les_liens_des_notes_sont_rendus_et_le_reste_est_echappe(): void
    {
        $this->assertSame(
            'En dessous : <a href="'.url('/produits/credit-tpe').'" class="font-semibold text-mint underline">Crédit TPE</a>, dès 100 000 F',
            Produit::noteHtml('En dessous : [Crédit TPE](/produits/credit-tpe), dès 100 000 F', false),
        );
        $this->assertSame('&lt;script&gt;x&lt;/script&gt; [lien](javascript:alert(1))', Produit::noteHtml('<script>x</script> [lien](javascript:alert(1))', true));
    }

    public function test_la_liste_des_icones_correspond_au_script_du_site(): void
    {
        preg_match_all("/'([a-z0-9-]+)': '</", file_get_contents(resource_path('js/maquette/icones.js')), $m);
        $this->assertSame($m[1], Icones::LISTE);
    }
}
