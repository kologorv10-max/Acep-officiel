<?php

namespace Tests\Feature;

use App\Enums\TypeGrille;
use App\Filament\Resources\GrillesSimulateur\Pages\CreateGrilleSimulateur;
use App\Filament\Resources\GrillesSimulateur\Pages\EditGrilleSimulateur;
use App\Filament\Resources\GrillesSimulateur\Pages\ListGrillesSimulateur;
use App\Models\GrilleSimulateur;
use App\Models\User;
use App\Support\DonneesSite;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\GrilleSimulateurSeeder;
use Database\Seeders\ProduitSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Étape 6a : grilles des simulateurs versionnées (Produits et services › Grilles des simulateurs) et leur application sur le site. */
class SimulateursTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, ContenusSeeder::class, ProduitSeeder::class]);
    }

    private function relire(string $page)
    {
        $this->app->forgetScopedInstances();

        return $this->get($page)->assertOk();
    }

    private function grilleCredit(float $taux, string $date, bool $officielle = false): GrilleSimulateur
    {
        return GrilleSimulateur::create(['type' => 'credit', 'date_effet' => $date, 'officielle' => $officielle, 'parametres' => ['taux_mensuel' => $taux]]);
    }

    public function test_sans_grille_en_base_les_valeurs_de_depart_et_le_seeder_les_reprend(): void
    {
        $avant = $this->sansNonce($this->relire('/credit')->getContent());
        $this->assertStringContainsString('<span data-out="taux">1,7867 %</span> par mois hors taxes', $avant);
        $this->assertStringContainsString('Total à rembourser, hors frais et taxes', $avant);
        $epargne = $this->sansNonce($this->relire('/epargne')->getContent());
        $this->assertStringContainsString('Dépôt à terme (DAT) · jusqu’à 8,0 %', $epargne);
        $this->assertStringContainsString('<option value="djigui" data-rate="3.5" data-mode="periodique" data-min="6">', $epargne);

        $this->seed(GrilleSimulateurSeeder::class);
        $this->seed(GrilleSimulateurSeeder::class);
        $this->assertSame(2, GrilleSimulateur::count());
        $this->assertSame($avant, $this->sansNonce($this->relire('/credit')->getContent()));
        $this->assertSame($epargne, $this->sansNonce($this->relire('/epargne')->getContent()));
    }

    public function test_la_grille_en_vigueur_est_la_plus_recente_dont_la_date_est_passee(): void
    {
        $this->seed(GrilleSimulateurSeeder::class);
        $ancienne = GrilleSimulateur::duType(TypeGrille::Credit)->first();
        $actuelle = $this->grilleCredit(1.75, today()->subDay()->toDateString());
        $future = $this->grilleCredit(1.5, today()->addMonth()->toDateString(), true);

        $this->assertTrue($actuelle->is(GrilleSimulateur::enVigueur(TypeGrille::Credit)));
        $this->assertSame(['Remplacée', 'En vigueur', 'À venir'], [$ancienne->etat(), $actuelle->etat(), $future->etat()]);
        foreach (['/', '/credit', '/produits/credit-tpe'] as $page) {
            $this->relire($page)->assertSee('Taux indicatif :')->assertSee('<span data-out="taux">1,75 %</span>', false)->assertDontSee('1,7867 %</span>', false);
        }
        $this->assertSame(1.75, app(DonneesSite::class)->pourScript()['creditRate']);

        // Le jour venu, la grille officielle s'applique d'elle-même, sans « indicatif »
        $this->travelTo(today()->addMonth()->addHour());
        $this->relire('/credit')->assertSee('<span data-out="taux">1,5 %</span>', false)->assertSee('Taux appliqué :')->assertDontSee('Taux indicatif');
    }

    public function test_formules_d_epargne_modifiees(): void
    {
        GrilleSimulateur::create(['type' => 'epargne', 'date_effet' => today(), 'officielle' => true, 'parametres' => ['formules' => [
            ['cle' => 'mbeog', 'nom' => 'Épargne Éducation', 'taux' => 4.5, 'jusqua' => false, 'mode' => 'periodique', 'duree_fixe' => null],
            ['cle' => 'nouvelle', 'nom' => 'Épargne Fête', 'taux' => 3, 'jusqua' => false, 'mode' => 'periodique', 'duree_fixe' => 12],
        ]]]);
        $page = $this->relire('/epargne')->assertSee('Épargne Éducation · 4,5 %')->assertSee('Épargne Fête · 3,0 %')->assertDontSee('Dépôt à terme (DAT) ·');
        $this->assertStringContainsString('value="nouvelle" data-rate="3.0" data-mode="periodique" data-duree="12"', $page->getContent());
        // Fiche dont la formule n'existe plus : la première formule est choisie
        $this->relire('/produits/depot-a-terme')->assertSee('<option value="mbeog" data-rate="4.5" data-mode="periodique" selected>', false);
    }

    public function test_ecran_versions_et_droits(): void
    {
        $this->seed(GrilleSimulateurSeeder::class);
        $technique = tap(User::factory()->create())->assignRole('technique');
        $this->actingAs($technique)->get('/admin/grilles-simulateurs')->assertOk()->assertSee('Officielle')->assertSee('TPE : 1,7867 % par mois')->assertSee('jusqu’à 8,0 %');
        $this->get('/admin/parametres')->assertDontSee('Taux d’exemple');

        $credit = GrilleSimulateur::duType(TypeGrille::Credit)->first();
        Livewire::test(ListGrillesSimulateur::class)
            ->callTableAction('nouvelleVersion', $credit, ['date_effet' => today()->addWeek()->toDateString()]);
        $nouvelle = GrilleSimulateur::latest('id')->first();
        $this->assertSame([1.7867, 'À venir'], [(float) $nouvelle->parametres['taux_mensuel'], $nouvelle->etat()]);

        Livewire::test(EditGrilleSimulateur::class, ['record' => $nouvelle->id])
            ->fillForm(['parametres.taux_mensuel' => 1.8, 'officielle' => true])->call('save')->assertHasNoFormErrors();
        $this->assertSame(1.8, (float) $nouvelle->fresh()->parametres['taux_mensuel']);
        Livewire::test(EditGrilleSimulateur::class, ['record' => $nouvelle->id])
            ->fillForm(['parametres.taux_mensuel' => 0])->call('save')->assertHasFormErrors(['parametres.taux_mensuel']);

        // Une grille à venir se supprime ; une grille appliquée (en vigueur ou remplacée) non
        $this->assertTrue($technique->can('delete', $nouvelle));
        $this->assertFalse($technique->can('delete', $credit));
        $this->travelTo(today()->addWeeks(2));
        $this->assertSame('Remplacée', $credit->etat());
        $this->assertFalse($technique->can('update', $credit));
        $this->get('/admin/grilles-simulateurs/'.$credit->id.'/edit')->assertForbidden();
        // Le super administrateur passe les policies (Gate) : l'écran le renvoie quand même vers la liste
        $this->actingAs(tap(User::factory()->create())->assignRole('super_admin'));
        Livewire::test(EditGrilleSimulateur::class, ['record' => $credit->id])->assertRedirect();
        $this->actingAs($technique);

        Livewire::test(CreateGrilleSimulateur::class)->fillForm(['type' => 'epargne', 'date_effet' => today()->addDay()->toDateString(), 'parametres.formules' => []])
            ->call('create')->assertHasFormErrors(['parametres.formules']);

        $this->actingAs(tap(User::factory()->create())->assignRole('communication'))->get('/admin/grilles-simulateurs')->assertForbidden();
    }
}
