<?php

namespace Tests\Feature;

use App\Filament\Pages\ParametresDuSite;
use App\Filament\Resources\Agences\Pages\EditAgence;
use App\Filament\Resources\QuestionFaqs\Pages\CreateQuestionFaq;
use App\Models\Agence;
use App\Models\QuestionFaq;
use App\Models\User;
use App\Settings\ParametresSite;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/** Étape 3a : Paramètres du site, Agences, FAQ — droits, saisie au back office, affichage sur le site. */
class ContenusBackOfficeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, ContenusSeeder::class]);
    }

    private function compte(string $role): User
    {
        return tap(User::factory()->create())->assignRole($role);
    }

    public function test_les_donnees_de_depart_sont_chargees(): void
    {
        $this->assertSame(11, Agence::count());
        $this->assertSame(18, QuestionFaq::count());
        $this->assertSame(6, QuestionFaq::where('accueil', true)->count());
    }

    public function test_droits_par_role(): void
    {
        $attendus = [
            'general' => [200, 200, 200],
            'communication' => [200, 200, 403],
            'technique' => [403, 403, 200],
            'rh' => [403, 403, 403],
            'reclamations' => [403, 403, 403],
        ];
        foreach ($attendus as $role => [$agences, $faq, $parametres]) {
            $u = $this->compte($role);
            $this->actingAs($u)->get('/admin/agences')->assertStatus($agences);
            $this->actingAs($u)->get('/admin/faq')->assertStatus($faq);
            $this->actingAs($u)->get('/admin/parametres')->assertStatus($parametres);
            $this->actingAs($u)->get('/admin/shield/roles')->assertForbidden();
        }
        $this->actingAs($this->compte('super_admin'))->get('/admin/shield/roles')->assertOk();
    }

    public function test_une_agence_modifiee_apparait_sur_le_site_et_au_journal(): void
    {
        $this->actingAs($this->compte('communication'));
        $agence = Agence::where('slug', 'pissy')->firstOrFail();

        Livewire::test(EditAgence::class, ['record' => $agence->getRouteKey()])
            ->fillForm(['nom' => 'Pissy Centre', 'telephone' => '+226 25 00 00 01'])
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame('Pissy Centre', $agence->fresh()->nom);
        $this->get('/agences')->assertOk()->assertSee('Pissy Centre')->assertSee('+226 25 00 00 01');
        $this->assertTrue(Activity::where('subject_type', Agence::class)->where('subject_id', $agence->id)->exists());
    }

    public function test_une_agence_depubliee_disparait_du_site(): void
    {
        Agence::where('slug', 'pissy')->update(['publie' => false]);
        $this->get('/agences')->assertDontSee('"id":"pissy"', false);
        $this->get('/')->assertSee('10 <span class="hidden md:inline">agences</span>', false);
    }

    public function test_une_question_creee_au_back_office_apparait_sur_la_faq(): void
    {
        $this->actingAs($this->compte('communication'));

        Livewire::test(CreateQuestionFaq::class)
            ->fillForm(['question' => 'Puis-je ouvrir un compte le samedi ?', 'reponse' => 'Non, nos agences ouvrent du lundi au vendredi.', 'theme' => 'agences', 'icone' => 'clock', 'publie' => true])
            ->call('create')->assertHasNoFormErrors();

        $this->get('/faq')->assertOk()->assertSee('Puis-je ouvrir un compte le samedi ?');
        QuestionFaq::where('theme', 'agences')->latest('id')->first()->update(['publie' => false]);
        $this->get('/faq')->assertDontSee('Puis-je ouvrir un compte le samedi ?');
    }

    public function test_les_parametres_modifies_sont_affiches_et_journalises(): void
    {
        $this->actingAs($this->compte('technique'));

        Livewire::test(ParametresDuSite::class)
            ->fillForm(['telephone' => '+226 25 99 99 99', 'heure_ouverture' => '08:00'])
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame('+226 25 99 99 99', app(ParametresSite::class)->telephone);
        $this->get('/contact')->assertSee('+226 25 99 99 99')->assertSee('tel:+22625999999', false)->assertSee('8h00');
        $journal = Activity::where('log_name', 'parametres')->latest('id')->first();
        $this->assertNotNull($journal);
        $this->assertSame(['telephone', 'heure_ouverture'], array_keys($journal->properties['attributes']));
    }

    public function test_une_heure_mal_saisie_est_refusee(): void
    {
        $this->actingAs($this->compte('technique'));
        Livewire::test(ParametresDuSite::class)->fillForm(['heure_fermeture' => '16h'])->call('save')
            ->assertHasFormErrors(['heure_fermeture']);
    }
}
