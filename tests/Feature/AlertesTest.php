<?php

namespace Tests\Feature;

use App\Enums\TypeDemande;
use App\Models\Candidature;
use App\Models\Demande;
use App\Models\User;
use App\Support\Alertes;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Cloche du back office : nouveaux dossiers au service concerné, dossier attribué, incidents ; sans donnée personnelle. */
class AlertesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function compte(string $role, bool $actif = true): User
    {
        return tap(User::factory()->create(['actif' => $actif]), fn (User $u) => $u->assignRole($role));
    }

    private function demande(): Demande
    {
        return Demande::create(['type' => TypeDemande::Credit, 'prenom' => 'Awa', 'nom' => 'Ouédraogo', 'telephone' => '70000000', 'produit' => 'Crédit TPE', 'consentement_le' => now()]);
    }

    public function test_nouvelle_demande_pour_la_relation_client_sans_donnee_personnelle(): void
    {
        $agent = $this->compte('reclamations');
        $inactif = $this->compte('reclamations', false);
        $rh = $this->compte('rh');

        $demande = $this->demande();

        $this->assertCount(1, $agent->notifications);
        $notification = $agent->notifications->first()->data;
        $this->assertSame("Nouvelle demande {$demande->numero}", $notification['title']);
        $this->assertStringContainsString('Crédit TPE', $notification['body']);
        $this->assertStringNotContainsString('Ouédraogo', json_encode($notification, JSON_UNESCAPED_UNICODE));
        $this->assertStringNotContainsString('70000000', json_encode($notification));
        $this->assertCount(0, $inactif->notifications);
        $this->assertCount(0, $rh->notifications);
    }

    public function test_nouvelle_candidature_pour_les_ressources_humaines(): void
    {
        $rh = $this->compte('rh');
        $agent = $this->compte('reclamations');

        $candidature = Candidature::create(['prenom' => 'Ali', 'nom' => 'Sawadogo', 'email' => 'ali@exemple.bf', 'telephone' => '70000001', 'consentement_le' => now()]);

        $this->assertSame("Nouvelle candidature {$candidature->numero}", $rh->notifications->first()->data['title']);
        $this->assertCount(0, $agent->notifications);
    }

    public function test_dossier_attribue_previent_l_agent_sauf_s_il_se_l_attribue(): void
    {
        $chef = $this->compte('general');
        $agent = $this->compte('reclamations');
        $demande = $this->demande();
        $agent->notifications()->delete();

        $this->actingAs($chef);
        $demande->update(['responsable_id' => $agent->id]);
        $this->assertSame("Demande {$demande->numero} vous est attribuée", $agent->fresh()->notifications->first()->data['title']);

        $agent->notifications()->delete();
        $this->actingAs($agent);
        $demande->update(['responsable_id' => null]);
        $demande->update(['responsable_id' => $agent->id]);
        $this->assertCount(0, $agent->fresh()->notifications);
    }

    public function test_incident_pour_l_equipe_technique(): void
    {
        $technique = $this->compte('technique');
        $super = $this->compte('super_admin');
        $communication = $this->compte('communication');

        Alertes::incident('Échec de la sauvegarde', 'disque plein', url('/admin/sauvegardes'));

        $this->assertCount(1, $technique->notifications);
        $this->assertCount(1, $super->notifications);
        $this->assertCount(0, $communication->notifications);
    }

    public function test_echec_du_test_de_restauration_alerte(): void
    {
        $technique = $this->compte('technique');
        \Illuminate\Support\Facades\Storage::fake('sauvegardes');

        $this->artisan('sauvegarde:tester')->assertFailed();

        $this->assertSame('Échec du test de restauration', $technique->notifications->first()->data['title']);
    }

    public function test_cloche_dans_le_back_office(): void
    {
        $this->actingAs($this->compte('reclamations'))->get('/admin')->assertOk()->assertSee('fi-topbar-database-notifications-btn', false);
    }
}
