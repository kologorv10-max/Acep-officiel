<?php

namespace Tests\Feature;

use App\Filament\Resources\Journal\JournalResource;
use App\Filament\Resources\Journal\Pages\ListJournal;
use App\Models\Redirection;
use App\Models\User;
use App\Support\Journal;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/** Administration › Journal des opérations : lecture seule, réservé au super administrateur et à la direction. */
class JournalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function compte(string $role, string $nom = 'Agent'): User
    {
        return tap(User::factory()->create(['name' => $nom]), fn (User $u) => $u->assignRole($role));
    }

    public function test_reserve_au_super_administrateur_et_a_la_direction(): void
    {
        foreach (['super_admin', 'general'] as $role) {
            $this->actingAs($this->compte($role))->get(JournalResource::getUrl('index'))->assertOk();
        }
        foreach (['technique', 'communication', 'rh', 'reclamations'] as $role) {
            $this->actingAs($this->compte($role))->get(JournalResource::getUrl('index'))->assertForbidden();
        }
    }

    public function test_lecture_seule(): void
    {
        $this->actingAs($this->compte('super_admin'));
        $this->assertFalse(JournalResource::canCreate());
        $this->assertSame(['index'], array_keys(JournalResource::getPages()));

        $entree = Activity::create(['log_name' => 'default', 'description' => 'updated', 'event' => 'updated']);
        $this->assertFalse(JournalResource::canEdit($entree));
        $this->assertFalse(JournalResource::canDelete($entree));
        $this->assertFalse(JournalResource::canDeleteAny());
    }

    public function test_operation_du_personnel_avec_le_detail_avant_apres(): void
    {
        $agent = $this->compte('general', 'Awa Ouédraogo');
        $this->actingAs($agent);
        $regle = Redirection::create(['source' => '/ancienne', 'destination' => '/credit', 'code' => 301, 'actif' => true]);
        $regle->update(['destination' => '/epargne']);
        // Opération du site public (sans auteur) : masquée par le filtre par défaut
        auth()->logout();
        Redirection::create(['source' => '/autre', 'destination' => '/credit', 'code' => 301, 'actif' => true]);
        $this->actingAs($agent);

        $modification = Activity::where('event', 'updated')->latest('id')->first();
        $this->assertSame('Awa Ouédraogo', Journal::auteur($modification));
        $this->assertSame('/ancienne', Journal::element($modification));
        $this->assertContains(['champ' => 'Nouvelle adresse', 'avant' => '/credit', 'apres' => '/epargne'], Journal::changements($modification));

        Livewire::test(ListJournal::class)
            ->assertCanSeeTableRecords([$modification])
            ->assertCanNotSeeTableRecords(Activity::whereNull('causer_id')->get())
            ->mountTableAction('detail', $modification)
            ->assertHasNoErrors();

        $detail = view('filament.journal.detail', ['lignes' => Journal::changements($modification)])->render();
        $this->assertStringContainsString('Nouvelle adresse', $detail);
        $this->assertStringContainsString('/epargne', $detail);
    }

    public function test_mot_de_passe_jamais_affiche_et_element_supprime_signale(): void
    {
        $entree = Activity::create([
            'log_name' => 'comptes', 'description' => 'updated', 'event' => 'updated',
            'subject_type' => User::class, 'subject_id' => 999,
            'properties' => ['old' => ['password' => 'ancien', 'name' => 'A'], 'attributes' => ['password' => 'nouveau', 'name' => 'B']],
        ]);

        $this->assertSame([['champ' => 'Nom', 'avant' => 'A', 'apres' => 'B']], Journal::changements($entree));
        // Élément supprimé : son nom s'il figure dans l'entrée, sinon son numéro
        $this->assertSame('B (supprimé)', Journal::element($entree));
        $entree->properties = [];
        $this->assertSame('n° 999 (supprimé)', Journal::element($entree));
    }

    public function test_export_excel(): void
    {
        $this->actingAs($this->compte('super_admin', 'Admin'));
        Redirection::create(['source' => '/x', 'destination' => '/credit', 'code' => 301, 'actif' => true]);

        Livewire::test(ListJournal::class)->callAction('exporter')->assertFileDownloaded();
    }
}
