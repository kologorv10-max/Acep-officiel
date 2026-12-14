<?php

namespace Tests\Feature;

use App\Enums\TypeDemande;
use App\Filament\Pages\DonneesPersonnellesPage;
use App\Models\Candidature;
use App\Models\Demande;
use App\Models\User;
use App\Support\DonneesPersonnelles;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/** Administration › Données personnelles : recherche, export (droit d'accès) et effacement, signalements conservés. */
class DonneesPersonnellesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
    }

    private function compte(string $role): User
    {
        return tap(User::factory()->create(), fn (User $u) => $u->assignRole($role));
    }

    private function dossiers(): array
    {
        return [
            'rappel' => Demande::create(['type' => TypeDemande::Rappel, 'prenom' => 'Awa', 'nom' => 'Ouédraogo', 'telephone' => '+226 70 12 34 56']),
            'credit' => Demande::create(['type' => TypeDemande::Credit, 'prenom' => 'Awa', 'nom' => 'Ouédraogo', 'telephone' => '00000000', 'email' => 'Awa@Exemple.bf', 'note_interne' => 'Note du service']),
            'signalement' => Demande::create(['type' => TypeDemande::Signalement, 'prenom' => 'Awa', 'nom' => 'Ouédraogo', 'telephone' => '70-12-34-56']),
            'candidature' => Candidature::create(['prenom' => 'Awa', 'nom' => 'Ouédraogo', 'email' => 'awa@exemple.bf', 'telephone' => '11111111']),
            'autre' => Demande::create(['type' => TypeDemande::Rappel, 'prenom' => 'Paul', 'nom' => 'Zongo', 'telephone' => '70 99 34 56']),
        ];
    }

    public function test_reserve_au_super_administrateur_et_a_la_direction(): void
    {
        foreach (['super_admin', 'general'] as $role) {
            $this->actingAs($this->compte($role))->get(DonneesPersonnellesPage::getUrl())->assertOk();
        }
        foreach (['technique', 'communication', 'rh', 'reclamations'] as $role) {
            $this->actingAs($this->compte($role))->get(DonneesPersonnellesPage::getUrl())->assertForbidden();
        }
    }

    public function test_recherche_par_email_et_huit_derniers_chiffres_du_telephone(): void
    {
        $d = $this->dossiers();
        $r = DonneesPersonnelles::rechercher(' AWA@exemple.bf ', '70123456');

        $this->assertEqualsCanonicalizing([$d['rappel']->id, $d['credit']->id], $r['demandes']->pluck('id')->all());
        $this->assertSame([$d['candidature']->id], $r['candidatures']->pluck('id')->all());
        $this->assertSame([$d['signalement']->id], $r['signalements']->pluck('id')->all());
        // Mêmes 4 derniers chiffres, mais pas les 8 : écarté
        $this->assertNotContains($d['autre']->id, $r['demandes']->pluck('id'));
        // Téléphone trop court : ignoré
        $this->assertSame(0, DonneesPersonnelles::nombre(DonneesPersonnelles::rechercher(null, '3456')));
    }

    public function test_export_sans_note_interne_et_trace_sans_identite(): void
    {
        $this->actingAs($this->compte('general'));
        $d = $this->dossiers();
        $d['credit']->avancer(null, 'Commentaire interne', false);
        $d['credit']->avancer(null, 'Dossier reçu', true);

        $export = DonneesPersonnelles::exporter(DonneesPersonnelles::rechercher('awa@exemple.bf', '70123456'));

        $this->assertSame('ACEP Burkina', $export['responsable']);
        $json = json_encode($export, JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Dossier reçu', $json);
        $this->assertStringNotContainsString('Commentaire interne', $json);
        $this->assertStringNotContainsString('Note du service', $json);

        $trace = Activity::where('log_name', 'donnees-personnelles')->sole();
        $this->assertSame('export', $trace->event);
        $this->assertSame(['demandes' => 2, 'candidatures' => 1, 'signalements' => 1], $trace->properties->all());
        $this->assertStringNotContainsString('awa', mb_strtolower(json_encode($trace->toArray())));
    }

    public function test_effacement_supprime_dossiers_pieces_et_journal_mais_garde_les_signalements(): void
    {
        $this->actingAs($this->compte('super_admin'));
        $d = $this->dossiers();
        $d['candidature']->addMedia(UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'))->toMediaCollection('cv');
        $this->assertTrue(Activity::where('subject_type', $d['credit']->getMorphClass())->where('subject_id', $d['credit']->id)->exists());

        Livewire::test(DonneesPersonnellesPage::class)
            ->set('email', 'awa@exemple.bf')->set('telephone', '70 12 34 56')
            ->call('rechercher')
            ->assertSee('4 dossier(s) trouvé(s)')
            ->callAction('effacer')
            ->assertNotified('3 dossier(s) effacé(s)');

        $this->assertNull(Demande::find($d['rappel']->id));
        $this->assertNull(Demande::find($d['credit']->id));
        $this->assertNull(Candidature::find($d['candidature']->id));
        $this->assertNotNull(Demande::find($d['signalement']->id));
        $this->assertNotNull(Demande::find($d['autre']->id));
        $this->assertSame(0, \Spatie\MediaLibrary\MediaCollections\Models\Media::count());
        $this->assertFalse(Activity::where('subject_type', $d['credit']->getMorphClass())->where('subject_id', $d['credit']->id)->exists());
        $this->assertSame('effacement', Activity::where('log_name', 'donnees-personnelles')->sole()->event);
    }

    public function test_saisie_obligatoire(): void
    {
        $this->actingAs($this->compte('general'));
        Livewire::test(DonneesPersonnellesPage::class)->call('rechercher')->assertHasErrors(['email', 'telephone']);
        Livewire::test(DonneesPersonnellesPage::class)->set('telephone', '12')->call('rechercher')->assertHasErrors(['telephone']);
    }
}
