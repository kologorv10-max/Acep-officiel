<?php

namespace Tests\Feature;

use App\Enums\TypeDemande;
use App\Filament\Resources\Candidatures\Pages\ListCandidatures;
use App\Filament\Resources\Demandes\Pages\ListDemandes;
use App\Filament\Resources\Demandes\Pages\ViewDemande;
use App\Models\Candidature;
use App\Models\Demande;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Traitement des dossiers : joindre le déposant (appel, WhatsApp), filtre « Mes dossiers », colonnes de la liste. */
class TraitementDossiersTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->agent = tap(User::factory()->create(), fn (User $u) => $u->assignRole('reclamations'));
        $this->actingAs($this->agent);
    }

    private function demande(string $telephone = '+226 70 12 34 56', ?int $responsable = null): Demande
    {
        return Demande::create(['type' => TypeDemande::Rappel, 'prenom' => 'Awa', 'nom' => 'Ouédraogo', 'telephone' => $telephone, 'responsable_id' => $responsable]);
    }

    public function test_numero_international_et_lien_whatsapp(): void
    {
        $this->assertSame('+22670123456', $this->demande('+226 70 12 34 56')->telephoneInternational());
        $this->assertSame('+22670998877', $this->demande('70 99 88 77')->telephoneInternational());
        $this->assertSame('+22566123456', $this->demande('00225 66 12 34 56')->telephoneInternational());

        $demande = $this->demande('70 99 88 77');
        $this->assertSame('https://wa.me/22670998877?text='.rawurlencode("Bonjour, ici ACEP Burkina, au sujet de votre demande {$demande->numero}."), $demande->lienWhatsapp());
        $this->assertStringNotContainsString('Ouédraogo', urldecode($demande->lienWhatsapp()));
    }

    public function test_boutons_appeler_et_whatsapp_sur_la_fiche(): void
    {
        $demande = $this->demande('70 99 88 77');

        Livewire::test(ViewDemande::class, ['record' => $demande->getRouteKey()])
            ->assertActionVisible('appeler')->assertActionHasUrl('appeler', 'tel:+22670998877')
            ->assertActionVisible('whatsapp')->assertActionHasUrl('whatsapp', $demande->lienWhatsapp())
            ->assertActionShouldOpenUrlInNewTab('whatsapp');
    }

    public function test_filtre_mes_dossiers_et_non_attribues(): void
    {
        $collegue = User::factory()->create();
        $mienne = $this->demande(responsable: $this->agent->id);
        $autre = $this->demande(responsable: $collegue->id);
        $libre = $this->demande();

        Livewire::test(ListDemandes::class)
            ->filterTable('dossiers', 'miens')->assertCanSeeTableRecords([$mienne])->assertCanNotSeeTableRecords([$autre, $libre])
            ->filterTable('dossiers', 'libres')->assertCanSeeTableRecords([$libre])->assertCanNotSeeTableRecords([$mienne, $autre]);
    }

    public function test_colonnes_de_la_liste_des_demandes(): void
    {
        $liste = Livewire::test(ListDemandes::class)
            ->assertTableColumnVisible('statut')
            ->assertTableColumnVisible('responsable.name');
        $colonne = fn (string $nom) => $liste->instance()->getTable()->getColumn($nom);
        $this->assertTrue($colonne('montant')->isToggledHiddenByDefault());
        $this->assertFalse($colonne('statut')->isToggledHiddenByDefault());
        $this->assertFalse($colonne('responsable.name')->isToggledHiddenByDefault());
    }

    public function test_filtre_mes_dossiers_des_candidatures(): void
    {
        $rh = tap(User::factory()->create(), fn (User $u) => $u->assignRole('rh'));
        $this->actingAs($rh);
        $mienne = Candidature::create(['prenom' => 'A', 'nom' => 'B', 'email' => 'a@b.bf', 'telephone' => '70000000', 'responsable_id' => $rh->id]);
        $libre = Candidature::create(['prenom' => 'C', 'nom' => 'D', 'email' => 'c@d.bf', 'telephone' => '70000001']);

        Livewire::test(ListCandidatures::class)
            ->filterTable('dossiers', 'miens')->assertCanSeeTableRecords([$mienne])->assertCanNotSeeTableRecords([$libre]);
    }
}
