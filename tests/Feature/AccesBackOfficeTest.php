<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Accès au back office : compte actif avec un rôle seulement. */
class AccesBackOfficeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_les_six_roles_existent(): void
    {
        $this->assertEqualsCanonicalizing(RoleSeeder::ROLES, \Spatie\Permission\Models\Role::pluck('name')->all());
    }

    public function test_un_compte_avec_un_role_ouvre_le_back_office(): void
    {
        $this->actingAs(tap(User::factory()->create())->assignRole('communication'))
            ->get('/admin')->assertOk();
    }

    public function test_un_compte_sans_role_est_refuse(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_un_compte_desactive_est_refuse(): void
    {
        $this->actingAs(tap(User::factory()->create(['actif' => false]))->assignRole('general'))
            ->get('/admin')->assertForbidden();
    }

    public function test_un_visiteur_est_renvoye_vers_la_connexion(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }
}
