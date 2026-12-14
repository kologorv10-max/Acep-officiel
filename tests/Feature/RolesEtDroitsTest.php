<?php

namespace Tests\Feature;

use App\Filament\Pages\RolesEtDroits;
use App\Models\User;
use App\Support\MatriceDroits;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Administration › Rôles et droits : matrice en lecture seule, à la place de l'écran « Rôles » de Shield. */
class RolesEtDroitsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function compte(string $role): User
    {
        return tap(User::factory()->create(), fn (User $u) => $u->assignRole($role));
    }

    public function test_acces_et_plus_d_ecran_de_modification_des_roles(): void
    {
        foreach (['super_admin', 'general', 'technique'] as $role) {
            $this->actingAs($this->compte($role))->get(RolesEtDroits::getUrl())->assertOk()
                ->assertSee('Écran par écran')->assertSee('Relation client (demandes)');
        }
        foreach (['communication', 'rh', 'reclamations'] as $role) {
            $this->actingAs($this->compte($role))->get(RolesEtDroits::getUrl())->assertForbidden();
        }
        $this->actingAs($this->compte('super_admin'))->get('/admin/shield/roles')->assertNotFound();
    }

    public function test_la_matrice_suit_les_permissions_reelles(): void
    {
        $ligne = fn (string $ecran) => collect(MatriceDroits::lignes())->firstWhere('ecran', $ecran);

        $demandes = $ligne('Demandes');
        $this->assertSame('modifier', $demandes['droits']['reclamations']);
        $this->assertNull($demandes['droits']['communication']);
        $this->assertSame('modifier', $demandes['droits']['super_admin']);

        $this->assertSame('modifier', $ligne('Candidatures')['droits']['rh']);
        $this->assertNull($ligne('Candidatures')['droits']['reclamations']);
        $this->assertSame('modifier', $ligne('Données personnelles')['droits']['general']);
        $this->assertNull($ligne('Données personnelles')['droits']['technique']);
        $this->assertSame('modifier', $ligne('Utilisateurs')['droits']['technique']);
        $this->assertSame('consulter', $ligne('Journal des opérations')['droits']['general']);
        $this->assertNull($ligne('Journal des opérations')['droits']['technique']);

        // Chaque écran de RoleSeeder::ECRANS apparaît pour son rôle
        foreach (RoleSeeder::ECRANS as $role => $modeles) {
            $ouverts = collect(MatriceDroits::lignes())->filter(fn ($l) => $l['droits'][$role] !== null)->count();
            $this->assertGreaterThanOrEqual(count($modeles), $ouverts, $role);
        }
    }
}
