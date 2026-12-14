<?php

namespace Tests\Feature;

use App\Filament\Resources\Redirections\Pages\EditRedirection;
use App\Models\Redirection;
use App\Models\User;
use Database\Seeders\ActualitesDocumentsOffresSeeder;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\ProduitSeeder;
use Database\Seeders\RedirectionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Redirections des anciennes adresses (acep-bf.com) : chaque adresse de l'inventaire mène en 301 à une page qui
 * répond ; règles exactes, à étoile, 410, inactives ; compteur de visites ; écran Réglages › Redirections.
 */
class RedirectionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([RoleSeeder::class, RedirectionSeeder::class]);
    }

    /** Adresse sur le domaine principal, sans ancre (après une requête sur acep-bf.com, url() suit ce domaine). */
    private function surDomainePrincipal(string $url): string
    {
        return rtrim(config('app.url'), '/').'/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');
    }

    public function test_chaque_adresse_de_l_inventaire_mene_en_301_a_une_page_qui_repond(): void
    {
        $this->seed([ContenusSeeder::class, ProduitSeeder::class, ActualitesDocumentsOffresSeeder::class]);
        $inventaire = array_filter(array_map('trim', file(base_path('tests/jeux/inventaire-acep-bf.txt'))), fn ($l) => $l !== '' && ! str_starts_with($l, '#'));
        $this->assertGreaterThan(190, count($inventaire));

        $base = parse_url(config('app.url'), PHP_URL_HOST);
        $erreurs = [];
        foreach ($inventaire as $ancienne) {
            $reponse = $this->get($ancienne);
            if ($reponse->getStatusCode() !== 301) {
                $erreurs[] = "{$ancienne} : {$reponse->getStatusCode()} au lieu de 301";

                continue;
            }
            $destination = $reponse->headers->get('Location');
            if (parse_url($destination, PHP_URL_HOST) !== $base) {
                $erreurs[] = "{$ancienne} : ne mène pas au nouveau domaine ({$destination})";

                continue;
            }
            // Une seule redirection : la destination répond directement
            $statut = $this->get($this->surDomainePrincipal($destination))->getStatusCode();
            if ($statut !== 200) {
                $erreurs[] = "{$ancienne} → {$destination} : {$statut}";
            }
        }
        $this->assertSame([], $erreurs);
    }

    public function test_une_adresse_de_l_ancien_domaine_hors_inventaire_garde_son_chemin(): void
    {
        $this->get('http://acep-bf.com/agences?ville=Kaya')->assertStatus(301)->assertRedirect(config('app.url').'/agences?ville=Kaya');
        $this->get('http://www.acep-bf.com/')->assertStatus(301)->assertRedirect(config('app.url').'/');
    }

    public function test_les_adresses_sont_normalisees(): void
    {
        $this->get('/Nos-Produits/Credits/')->assertStatus(301)->assertRedirect(url('/credit'));
        $this->get('/notre-identite?utm_source=x')->assertRedirect(url('/qui-sommes-nous'));
        Redirection::create(['source' => '/épargne-libre', 'destination' => '/epargne']);
        $this->get('/%C3%A9pargne-libre')->assertRedirect(url('/epargne'));
    }

    public function test_la_regle_exacte_passe_avant_le_prefixe_le_plus_long(): void
    {
        $this->get('/nos-produits/epargne-logement')->assertRedirect(url('/produits/epargne-logement'));
        $this->get('/nos-produits/autre-chose')->assertRedirect(url('/credit'));
        $this->get('/blog-grid-4-columns-no-space')->assertRedirect(url('/actualites'));
        $this->get('/2023/02/21/diner-gala-10-ans')->assertRedirect(url('/actualites/diner-gala-10-ans'));
        $this->get('/2023/05/01/article-inconnu')->assertRedirect(url('/actualites'));
    }

    public function test_ancre_conservee_et_adresse_externe_acceptee(): void
    {
        $this->get('/nos-valeurs')->assertRedirect(url('/qui-sommes-nous#valeurs'));
        Redirection::create(['source' => '/facebook', 'destination' => 'https://web.facebook.com/ACEPBurkina', 'code' => 302]);
        $this->get('/facebook')->assertStatus(302)->assertRedirect('https://web.facebook.com/ACEPBurkina');
    }

    public function test_410_pour_une_page_supprimee_et_regle_inactive_ignoree(): void
    {
        Redirection::create(['source' => '/ancien-jeu-concours', 'destination' => '/', 'code' => 410]);
        $this->get('/ancien-jeu-concours')->assertStatus(410);

        Redirection::where('source', '/notre-identite')->first()->update(['actif' => false]);
        $this->get('/notre-identite')->assertNotFound();
    }

    public function test_les_visites_sont_comptees_sans_modifier_la_regle(): void
    {
        $regle = Redirection::where('source', '/notre-identite')->first();
        $modifiee = $regle->updated_at;

        $this->get('/notre-identite');
        $this->get('/notre-identite');

        $regle->refresh();
        $this->assertSame(2, $regle->visites);
        $this->assertNotNull($regle->derniere_visite_le);
        $this->assertTrue($regle->updated_at->equalTo($modifiee));
    }

    public function test_ni_les_envois_ni_le_back_office_ne_sont_rediriges(): void
    {
        Redirection::create(['source' => '/formulaires/contact', 'destination' => '/']);
        $this->post('/formulaires/contact', [])->assertStatus(302)->assertSessionHasErrors();

        $this->get('/admin/login')->assertOk();
    }

    public function test_une_regle_modifiee_s_applique_aussitot(): void
    {
        $this->get('/notre-identite')->assertRedirect(url('/qui-sommes-nous'));
        Redirection::where('source', '/notre-identite')->first()->update(['destination' => '/contact']);
        $this->get('/notre-identite')->assertRedirect(url('/contact'));
    }

    public function test_ecran_reserve_a_la_direction_et_a_l_equipe_technique(): void
    {
        foreach (['general' => 200, 'technique' => 200, 'communication' => 403, 'rh' => 403, 'reclamations' => 403] as $role => $statut) {
            $agent = tap(User::factory()->create())->assignRole($role);
            $this->actingAs($agent)->get('/admin/redirections')->assertStatus($statut);
        }
    }

    public function test_source_normalisee_et_back_office_refuse(): void
    {
        $this->actingAs(tap(User::factory()->create())->assignRole('technique'));
        $regle = Redirection::where('source', '/notre-identite')->first();

        Livewire::test(EditRedirection::class, ['record' => $regle->getRouteKey()])
            ->fillForm(['source' => '/Notre-Identite-2/', 'destination' => '/qui-sommes-nous'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('/notre-identite-2', $regle->refresh()->source);

        Livewire::test(EditRedirection::class, ['record' => $regle->getRouteKey()])
            ->fillForm(['source' => '/admin/login'])
            ->call('save')
            ->assertHasFormErrors(['source']);
    }

    public function test_une_regle_vers_la_page_demandee_ne_tourne_pas_en_boucle(): void
    {
        Redirection::create(['source' => '/credit', 'destination' => '/credit#tpe', 'code' => 301, 'active' => true]);

        $this->get('/credit')->assertOk();
        $this->get('https://acep-bf.com/credit')->assertRedirect(rtrim(config('app.url'), '/').'/credit#tpe');
    }
}
