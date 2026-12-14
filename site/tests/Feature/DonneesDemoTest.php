<?php

namespace Tests\Feature;

use App\Console\Commands\DonneesDemo;
use App\Models\Candidature;
use App\Models\Demande;
use App\Models\User;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** php artisan demo:donnees : création hors production seulement, retrait (--supprimer) permis partout. */
class DonneesDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, ContenusSeeder::class]);
        User::factory()->create();
    }

    private function demos(): int
    {
        return Demande::where('email', 'like', '%'.DonneesDemo::DOMAINE)->count()
            + Candidature::where('email', 'like', '%'.DonneesDemo::DOMAINE)->count();
    }

    public function test_creation_puis_retrait(): void
    {
        $this->artisan('demo:donnees')->assertSuccessful();
        $this->assertGreaterThan(0, $this->demos());
        $reelle = Demande::create(['type' => 'rappel', 'nom' => 'Vrai client', 'telephone' => '70000009', 'email' => 'client@exemple.bf']);

        $this->artisan('demo:donnees --supprimer')->assertSuccessful();
        $this->assertSame(0, $this->demos());
        $this->assertNotNull($reelle->fresh());
    }

    public function test_en_production_seul_le_retrait_est_permis(): void
    {
        $this->artisan('demo:donnees')->assertSuccessful();
        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('demo:donnees')->assertFailed();
        $this->artisan('demo:donnees --supprimer')->assertSuccessful();
        $this->assertSame(0, $this->demos());
    }
}
