<?php

namespace Tests\Feature;

use App\Filament\Pages\StatistiquesSite;
use App\Models\User;
use App\Support\Statistiques;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Statistiques de fréquentation (14/12/2026) : pages vues comptées par le serveur (sans cookie ni IP conservée),
 * visiteurs différents par empreinte du jour effacée la nuit, écran Site web › Statistiques.
 */
class StatistiquesTest extends TestCase
{
    use RefreshDatabase;

    private const TELEPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1';

    private const ORDINATEUR = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, ContenusSeeder::class]);
    }

    private function visiter(string $chemin, string $navigateur = self::ORDINATEUR, ?string $origine = null, string $ip = '10.0.0.1'): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->withHeaders(array_filter(['User-Agent' => $navigateur, 'Referer' => $origine]))
            ->get($chemin);
    }

    private function vues(array $criteres = []): int
    {
        return (int) DB::table('statistiques_pages')->where($criteres)->sum('vues');
    }

    public function test_pages_vues_comptees_par_chemin_langue_appareil_et_provenance(): void
    {
        $this->visiter('/credit', self::TELEPHONE, 'https://www.google.com/');
        $this->visiter('/credit', self::TELEPHONE, 'https://www.google.bf/search?q=acep');
        $this->visiter('/en/agences', self::ORDINATEUR, 'https://l.facebook.com/l.php?u=x');
        $this->visiter('/faq?utm_source=whatsapp');
        $this->visiter('/faq', self::ORDINATEUR, url('/credit'));

        $this->assertSame(2, $this->vues(['chemin' => '/credit', 'appareil' => 'telephone', 'source' => 'Google', 'langue' => 'fr']));
        $this->assertSame(1, $this->vues(['chemin' => '/agences', 'langue' => 'en', 'source' => 'Facebook']));
        $this->assertSame(1, $this->vues(['chemin' => '/faq', 'source' => 'WhatsApp']));
        $this->assertSame(1, $this->vues(['chemin' => '/faq', 'source' => Statistiques::INTERNE]));
        $this->assertSame(5, $this->vues());
    }

    public function test_pas_compte_robots_erreurs_personnel_et_requetes_non_html(): void
    {
        $this->visiter('/credit', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)');
        $this->visiter('/credit', 'Mozilla/5.0 HeadlessChrome/131.0');
        $this->visiter('/credit', '');
        $this->visiter('/page-qui-n-existe-pas');
        $this->visiter('/sitemap.xml');
        $this->withHeaders(['User-Agent' => self::ORDINATEUR, 'Sec-Purpose' => 'prefetch'])->get('/credit');
        $this->postJson('/assistant/question', ['question' => 'horaires']);
        $this->actingAs(tap(User::factory()->create())->assignRole('communication'));
        $this->visiter('/credit');

        $this->assertSame(0, $this->vues());
    }

    public function test_appareils_et_provenances(): void
    {
        $this->assertSame('telephone', Statistiques::appareil(self::TELEPHONE));
        $this->assertSame('telephone', Statistiques::appareil('Mozilla/5.0 (Linux; Android 14; SM-A145F) Chrome/131 Mobile Safari/537.36'));
        $this->assertSame('tablette', Statistiques::appareil('Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X)'));
        $this->assertSame('tablette', Statistiques::appareil('Mozilla/5.0 (Linux; Android 13; SM-X200) Chrome/131 Safari/537.36'));
        $this->assertSame('ordinateur', Statistiques::appareil(self::ORDINATEUR));
        $this->assertTrue(Statistiques::estRobot('facebookexternalhit/1.1'));
        $this->assertTrue(Statistiques::estRobot('WhatsApp/2.23.20.0'));
        $this->assertFalse(Statistiques::estRobot(self::TELEPHONE));
    }

    public function test_visiteurs_differents_sans_ip_conservee_puis_consolides_la_nuit(): void
    {
        $this->visiter('/', ip: '10.0.0.1');
        $this->visiter('/credit', ip: '10.0.0.1');
        $this->visiter('/', ip: '10.0.0.2');
        $this->assertSame(2, DB::table('statistiques_empreintes')->count());
        $this->assertSame(2, Statistiques::totaux(7)['visiteurs']);
        $this->assertSame(3, Statistiques::totaux(7)['vues']);
        // Aucune adresse IP ni navigateur en clair
        $tout = json_encode([DB::table('statistiques_pages')->get(), DB::table('statistiques_empreintes')->get()]);
        $this->assertStringNotContainsString('10.0.0', $tout);
        $this->assertStringNotContainsString('Windows', $tout);

        // La nuit suivante : visiteurs comptés, empreintes supprimées
        $this->travel(1)->days();
        $this->assertSame(1, Statistiques::consolider());
        $this->assertSame(0, DB::table('statistiques_empreintes')->count());
        $this->assertSame(2, (int) DB::table('statistiques_jours')->value('visiteurs'));
        $this->assertSame(2, Statistiques::totaux(7)['visiteurs']);

        // Le lendemain, la même personne a une autre empreinte (sel du jour) : impossible de la suivre
        $this->visiter('/', ip: '10.0.0.1');
        $this->assertSame(3, Statistiques::totaux(7)['visiteurs']);

        // Conservation 25 mois
        $this->travel(26)->months();
        Statistiques::consolider();
        $this->assertSame(0, DB::table('statistiques_pages')->where('jour', '<', now()->subMonths(25))->count());
        $this->assertSame(0, DB::table('statistiques_jours')->where('jour', '<', now()->subMonths(25))->count());
    }

    public function test_ecran_statistiques_et_droits(): void
    {
        $this->visiter('/credit', self::TELEPHONE, 'https://www.google.com/');
        $this->visiter('/produits/credit-tpe');

        foreach (['general' => 200, 'communication' => 200, 'technique' => 403, 'reclamations' => 403, 'rh' => 403] as $role => $code) {
            $this->actingAs(tap(User::factory()->create())->assignRole($role))->get('/admin/statistiques')->assertStatus($code);
        }

        $this->actingAs(tap(User::factory()->create())->assignRole('general'));
        $this->get('/admin/statistiques')->assertOk()
            ->assertSee('Statistiques de fréquentation')->assertSee('Crédit')->assertSee('/credit')
            ->assertSee('Google')->assertSee('Téléphone');
        Livewire::test(StatistiquesSite::class)->call('choisirPeriode', '365')->assertSet('periode', '365')->assertOk()
            ->call('choisirPeriode', 'nimporte')->assertSet('periode', '30');
    }

    public function test_nom_des_pages(): void
    {
        $this->assertSame('Accueil', Statistiques::nomPage('/'));
        $this->assertSame('Crédit', Statistiques::nomPage('/credit'));
        $this->assertSame('/inconnue/x/y', Statistiques::nomPage('/inconnue/x/y'));
    }

    public function test_politique_de_confidentialite(): void
    {
        $this->get('/confidentialite')->assertOk()->assertSee('statistiques de fréquentation anonymes')->assertSee('25 mois');
    }
}
