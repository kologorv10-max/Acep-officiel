<?php

namespace Tests\Feature;

use App\Enums\StatutDemande;
use App\Enums\TypeDemande;
use App\Filament\Widgets\ActiviteDemandes;
use App\Filament\Widgets\ASurveiller;
use App\Filament\Widgets\ChiffresCles;
use App\Filament\Widgets\DernieresDemandes;
use App\Filament\Widgets\SuiviDemandes;
use App\Models\Demande;
use App\Models\User;
use App\Support\SyntheseBackOffice;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tableau de bord du back office : blocs selon les droits, chiffres de la synthèse. */
class TableauDeBordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function compte(string $role): User
    {
        return tap(User::factory()->create())->assignRole($role);
    }

    public function test_le_tableau_de_bord_s_affiche_pour_chaque_role(): void
    {
        foreach (RoleSeeder::ROLES as $role) {
            $this->actingAs($this->compte($role))->get('/admin')
                ->assertOk()
                ->assertSee('acep-tdb-bandeau', false);
        }
    }

    public function test_les_blocs_des_demandes_sont_reserves_aux_roles_qui_les_traitent(): void
    {
        $this->actingAs($this->compte('reclamations'));
        $this->assertTrue(ActiviteDemandes::canView());
        $this->assertTrue(SuiviDemandes::canView());
        $this->assertTrue(DernieresDemandes::canView());

        $this->actingAs($this->compte('communication'));
        $this->assertFalse(ActiviteDemandes::canView());
        $this->assertFalse(SuiviDemandes::canView());
        $this->assertFalse(DernieresDemandes::canView());
        $this->assertTrue(ChiffresCles::canView());
        $this->assertTrue(ASurveiller::canView());

        $this->actingAs($this->compte('technique'));
        // Technique : « À surveiller » pour les alertes de la surveillance du site (Administration › Surveillance)
        $this->assertTrue(ASurveiller::canView());
    }

    public function test_la_synthese_compte_les_demandes_a_traiter_et_en_retard(): void
    {
        Demande::create(['type' => TypeDemande::Rappel, 'nom' => 'Récente', 'telephone' => '70000001']);
        $ancienne = Demande::create(['type' => TypeDemande::Credit, 'nom' => 'Ancienne', 'telephone' => '70000002']);
        $ancienne->forceFill(['created_at' => now()->subDays(SyntheseBackOffice::joursRetard() + 1)])->saveQuietly();
        Demande::create(['type' => TypeDemande::Contact, 'nom' => 'Traitée', 'telephone' => '70000003', 'statut' => StatutDemande::Finalisee]);

        $this->assertSame(2, SyntheseBackOffice::demandesATraiter());
        $this->assertSame(1, SyntheseBackOffice::demandesEnRetard());
        $this->assertSame(3, array_sum(SyntheseBackOffice::demandesParStatut()));
    }

    public function test_le_delai_de_retard_se_regle_dans_les_parametres(): void
    {
        $this->assertSame(2, SyntheseBackOffice::joursRetard());
        $demande = Demande::create(['type' => TypeDemande::Rappel, 'nom' => 'Cinq jours', 'telephone' => '70000004']);
        $demande->forceFill(['created_at' => now()->subDays(5)])->saveQuietly();

        $parametres = app(\App\Settings\ParametresSite::class);
        $parametres->delai_retard_jours = 7;
        $parametres->save();
        \Illuminate\Support\Once::flush(); // once() : une lecture par requête
        $this->assertSame(7, SyntheseBackOffice::joursRetard());
        $this->assertSame(0, SyntheseBackOffice::demandesEnRetard());

        // Valeur hors bornes enregistrée par erreur : 30 jours au plus
        $parametres->delai_retard_jours = 400;
        $parametres->save();
        \Illuminate\Support\Once::flush(); // once() : une lecture par requête
        $this->assertSame(30, SyntheseBackOffice::joursRetard());
    }
}
