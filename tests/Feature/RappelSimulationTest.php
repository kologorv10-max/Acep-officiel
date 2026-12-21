<?php

namespace Tests\Feature;

use App\Enums\TypeDemande;
use App\Filament\Resources\Demandes\Pages\ListDemandes;
use App\Filament\Resources\Demandes\Pages\ViewDemande;
use App\Models\Demande;
use App\Models\User;
use App\Notifications\NouvelleSoumission;
use App\Support\SimulationRappel;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\ProduitSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * « Être rappelé » après une simulation : encadré sous le résultat des simulateurs, simulation recalculée par le serveur
 * et jointe à la demande, nom, prénom et téléphone seulement, affichage au back office (Relation client › Demandes).
 */
class RappelSimulationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
        $this->seed([RoleSeeder::class, ContenusSeeder::class, ProduitSeeder::class]);
    }

    private function envoyer(array $donnees)
    {
        return $this->withHeader('Referer', url('/credit'))->postJson(route('formulaires.rappel-simulation'), $donnees + [
            'nom' => 'Ouédraogo', 'prenom' => 'Awa', 'telephone' => '+226 70 12 34 56', '_formulaire' => 'srs-a',
        ]);
    }

    public function test_l_encadre_est_sous_chaque_simulateur(): void
    {
        foreach (['/credit', '/epargne', '/'] as $page) {
            $this->get($page)->assertOk()
                ->assertSee('<form id="srs-a" method="post" action="'.route('formulaires.rappel-simulation').'"', false)
                ->assertSee('data-rappel-simulation', false)
                ->assertSee('Ce résultat vous intéresse ?');
            // Nom, prénom et téléphone seulement (14/12/2026)
            preg_match('#<form id="srs-a".*?</form>#s', $this->get($page)->getContent(), $form);
            preg_match_all('#<(?:input|select|textarea)(?![^>]*type="hidden")[^>]*name="([a-z_-]+)"#', $form[0], $champs);
            $this->assertSame(['nom', 'prenom', 'telephone'], array_values(array_diff($champs[1], ['site_web'])), $page);
        }
        $this->get('/en/credit')->assertOk()->assertSee('Interested in this result?');
    }

    public function test_un_rappel_de_credit_garde_la_simulation_recalculee_par_le_serveur(): void
    {
        // Mensualité trafiquée dans la page : ignorée, le serveur refait le calcul
        $this->envoyer(['sim_type' => 'credit', 'sim_montant' => 1500000, 'sim_duree' => 12, 'sim_activite' => 'artisanat',
            'mensualite' => 1])
            ->assertCreated()->assertJsonStructure(['numero']);

        $demande = Demande::sole();
        $this->assertSame(TypeDemande::Rappel, $demande->type);
        $this->assertSame(1500000, $demande->montant);
        $this->assertSame(12, $demande->duree_mois);
        $this->assertSame(['Awa', 'Ouédraogo'], [$demande->prenom, $demande->nom]);
        $this->assertNull($demande->agence_id);
        $simulation = $demande->simulation();
        $this->assertSame(139990, $simulation['mensualite']); // 1 500 000 F sur 12 mois à 1,7867 % par mois, grille officielle TPE (même calcul que site.js)
        $this->assertSame('Artisanat / atelier', $simulation['activite']);
        $this->assertTrue($simulation['officielle']);
        $this->assertStringNotContainsString('exemple, non contractuel', SimulationRappel::lignes($simulation)['Taux appliqué']);
        // Activité « Entreprise (PME) » : taux du Crédit PME (1,483 % par mois)
        $this->assertSame(137380, SimulationRappel::calculer(['sim_type' => 'credit', 'sim_montant' => 1500000, 'sim_duree' => 12, 'sim_activite' => 'entreprise'])['mensualite']);
        $this->assertSame([], $demande->reponses());

        // Alerte au service : la simulation, jamais le nom ni le téléphone
        Notification::assertSentTo(new AnonymousNotifiable, NouvelleSoumission::class, function (NouvelleSoumission $n) {
            $texte = implode(' ', $n->toMail(new AnonymousNotifiable)->introLines);

            return str_contains($texte, 'Mensualité estimée : 139 990 FCFA') && ! str_contains($texte, 'Awa') && ! str_contains($texte, '70 12');
        });
    }

    public function test_un_rappel_d_epargne_applique_la_formule_de_la_grille(): void
    {
        $this->envoyer(['sim_type' => 'epargne', 'sim_produit' => 'djigui', 'sim_initial' => 50000, 'sim_versement' => 25000, 'sim_duree' => 6])
            ->assertCreated();
        $simulation = Demande::sole()->simulation();
        $this->assertSame('epargne', $simulation['type']);
        $this->assertSame(200000, $simulation['depots']);
        $this->assertSame(6, $simulation['duree_mois']);
        $this->assertGreaterThan(200000, $simulation['capital_estime']);
        // Durées des Conditions tarifaires : Sounoogo 6 à 12 mois, Éducation 9 mois au moins, Logement 3 ans, Djigui au-delà de 6
        $duree = fn (string $produit, int $mois) => SimulationRappel::calculer(['sim_type' => 'epargne', 'sim_produit' => $produit, 'sim_initial' => 50000, 'sim_duree' => $mois])['duree_mois'] ?? null;
        $this->assertSame([null, null, null, 12, 9, 36, 24], [$duree('sounoogo', 60), $duree('mbeog', 6), $duree('mroogo', 24), $duree('sounoogo', 12), $duree('mbeog', 9), $duree('mroogo', 36), $duree('djigui', 24)]);
    }

    public function test_prenom_et_simulation_sont_obligatoires(): void
    {
        $this->withHeader('Referer', url('/credit'))->postJson(route('formulaires.rappel-simulation'), [
            'nom' => 'Ouédraogo', 'telephone' => '+226 70 12 34 56', 'sim_type' => 'credit', 'sim_montant' => 1500000, 'sim_duree' => 12,
        ])->assertUnprocessable()->assertJsonValidationErrors('prenom');
        $this->envoyer(['sim_type' => 'credit', 'sim_montant' => 50, 'sim_duree' => 12])->assertUnprocessable()->assertJsonValidationErrors('sim_type');
        $this->envoyer(['sim_type' => 'epargne', 'sim_produit' => 'inconnue', 'sim_initial' => 1000])->assertUnprocessable()->assertJsonValidationErrors('sim_type');
        $this->envoyer([])->assertUnprocessable()->assertJsonValidationErrors('sim_type');
        $this->assertSame(0, Demande::count());
    }

    public function test_le_back_office_affiche_et_filtre_les_rappels_apres_simulation(): void
    {
        $this->envoyer(['sim_type' => 'credit', 'sim_montant' => 3000000, 'sim_duree' => 24])->assertCreated();
        $simple = Demande::create(['type' => TypeDemande::Rappel, 'nom' => 'Sans simulation', 'telephone' => '70000000']);
        $avecSimulation = Demande::where('id', '!=', $simple->id)->sole();

        $this->actingAs(tap(User::factory()->create())->assignRole('super_admin'));
        Livewire::test(ListDemandes::class)
            ->assertCanSeeTableRecords([$avecSimulation, $simple])
            ->assertSee('Après simulation : Crédit 3 000 000 FCFA · 24 mois')
            ->filterTable('apres_simulation')
            ->assertCountTableRecords(1)
            ->assertCanSeeTableRecords([$avecSimulation]);
        Livewire::test(ViewDemande::class, ['record' => $avecSimulation->getRouteKey()])
            ->assertSee('Simulation faite par le client')
            ->assertSee('Mensualité estimée')
            ->assertSee('Total à rembourser (hors frais et taxes)');
        Livewire::test(ViewDemande::class, ['record' => $simple->getRouteKey()])
            ->assertDontSee('Simulation faite par le client');
    }

    /** Filament passe la requête de la liste au filtre par le nom du paramètre ($query) : un autre nom n'a aucun effet. */
    public function test_le_filtre_periode_des_demandes_s_applique(): void
    {
        $ancienne = Demande::create(['type' => TypeDemande::Rappel, 'nom' => 'Ancienne', 'telephone' => '70000000']);
        $ancienne->forceFill(['created_at' => now()->subMonths(3)])->saveQuietly();
        $recente = Demande::create(['type' => TypeDemande::Rappel, 'nom' => 'Récente', 'telephone' => '70000001']);

        $this->actingAs(tap(User::factory()->create())->assignRole('super_admin'));
        Livewire::test(ListDemandes::class)
            ->filterTable('periode', ['du' => now()->subWeek()->toDateString(), 'au' => null])
            ->assertCountTableRecords(1)
            ->assertCanSeeTableRecords([$recente]);
    }
}
