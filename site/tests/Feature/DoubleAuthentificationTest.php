<?php

namespace Tests\Feature;

use App\Filament\Resources\Utilisateurs\Pages\EditUtilisateur;
use App\Filament\Resources\Utilisateurs\Pages\ListUtilisateurs;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/** Double authentification du back office : facultative, obligatoire par rôle (DOUBLE_AUTH_ROLES), réinitialisable. */
class DoubleAuthentificationTest extends TestCase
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

    public function test_secret_et_codes_chiffres_et_absents_du_journal(): void
    {
        $agent = $this->compte('communication');
        $agent->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $agent->saveAppAuthenticationRecoveryCodes(['aaaa-bbbb']);

        $brut = DB::table('users')->where('id', $agent->id)->first();
        $this->assertNotSame('JBSWY3DPEHPK3PXP', $brut->app_authentication_secret);
        $this->assertStringNotContainsString('aaaa-bbbb', $brut->app_authentication_recovery_codes);
        $this->assertSame('JBSWY3DPEHPK3PXP', $agent->fresh()->getAppAuthenticationSecret());
        $this->assertArrayNotHasKey('app_authentication_secret', $agent->fresh()->toArray());
        $this->assertStringNotContainsString('JBSWY3DPEHPK3PXP', Activity::all()->toJson());
    }

    public function test_facultative_par_defaut(): void
    {
        config(['site.double_auth_roles' => []]);
        $this->actingAs($this->compte('super_admin'))->get('/admin')->assertOk();
    }

    public function test_obligatoire_pour_les_roles_choisis(): void
    {
        config(['site.double_auth_roles' => ['super_admin', 'technique']]);

        $technique = $this->compte('technique');
        $this->assertTrue($technique->doitAvoirLaDoubleAuthentification());
        $this->actingAs($technique)->get('/admin')->assertRedirectContains('multi-factor-authentication');

        // Une fois configurée, l'accès est rendu
        $technique->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->actingAs($technique->fresh())->get('/admin')->assertOk();

        // Les autres rôles restent libres
        $this->actingAs($this->compte('communication'))->get('/admin')->assertOk();
    }

    public function test_reinitialisation_par_le_super_administrateur(): void
    {
        $super = $this->compte('super_admin');
        $agent = $this->compte('communication');
        $agent->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $agent->saveAppAuthenticationRecoveryCodes(['aaaa-bbbb']);
        $this->actingAs($super);

        Livewire::test(ListUtilisateurs::class)->assertTableColumnStateSet('double_auth', 'Activée', $agent);

        Livewire::test(EditUtilisateur::class, ['record' => $agent->getRouteKey()])
            ->callAction('reinitialiser_double_auth');

        $agent->refresh();
        $this->assertFalse($agent->aLaDoubleAuthentification());
        $this->assertNull($agent->getAppAuthenticationRecoveryCodes());
        $this->assertSame(1, Activity::where('event', 'double_authentification')->where('subject_id', $agent->id)->where('causer_id', $super->id)->count());
    }

    public function test_pas_de_reinitialisation_de_son_propre_compte_ni_sans_double_authentification(): void
    {
        $super = $this->compte('super_admin');
        $super->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $sans = $this->compte('communication');
        $this->actingAs($super);

        Livewire::test(EditUtilisateur::class, ['record' => $super->getRouteKey()])->assertActionHidden('reinitialiser_double_auth');
        Livewire::test(EditUtilisateur::class, ['record' => $sans->getRouteKey()])->assertActionHidden('reinitialiser_double_auth');
    }
}
