<?php

namespace Tests\Feature;

use App\Filament\Pages\ParametresDuSite;
use App\Filament\Resources\Agences\Pages\EditAgence;
use App\Filament\Resources\QuestionFaqs\Pages\CreateQuestionFaq;
use App\Models\Agence;
use App\Models\ImageSite;
use App\Models\QuestionFaq;
use App\Models\User;
use App\Settings\ParametresSite;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\ProduitSeeder;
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
        $this->assertSame(17, Agence::count());
        $this->assertSame(49, QuestionFaq::count());
        $this->assertSame(7, QuestionFaq::where('accueil', true)->count());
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
            // Écran « Rôles » de Shield retiré (droits en lecture seule dans Administration › Rôles et droits)
            $this->actingAs($u)->get('/admin/shield/roles')->assertNotFound();
            $this->actingAs($u)->get('/admin/roles-et-droits')->assertStatus(in_array($role, ['general', 'technique'], true) ? 200 : 403);
        }
        $this->actingAs($this->compte('super_admin'))->get('/admin/roles-et-droits')->assertOk();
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

    /** Photo de l'agence (médiathèque) : affichée sur sa fiche de l'accueil seulement si elle est choisie. */
    public function test_photo_de_l_agence(): void
    {
        $this->actingAs($this->compte('communication'));
        $siege = Agence::where('est_siege', true)->firstOrFail();
        $image = ImageSite::create(['origine' => 'images/siege_n-800.webp', 'description' => ['fr' => 'Le siège']]);

        // Sans photo : aucune image de façade sur les fiches de l'accueil
        $this->get('/')->assertOk()->assertDontSee('siege_n-800.webp', false)->assertDontSee('agence-facade.webp" alt="Agence', false);

        Livewire::test(EditAgence::class, ['record' => $siege->getRouteKey()])
            ->fillForm(['image_id' => $image->id])->call('save')->assertHasNoFormErrors();
        $this->assertSame($image->id, $siege->fresh()->image_id);
        app()->forgetScopedInstances();
        $this->get('/')->assertOk()->assertSee('/images/siege_n-800.webp', false)
            ->assertSee('alt="Agence '.e($siege->nomCourt()).'"', false);
        // Comptée comme utilisée dans la médiathèque
        $this->assertContains($image->id, ImageSite::idsUtilisees());

        // Photo retirée : la fiche revient sans image
        Livewire::test(EditAgence::class, ['record' => $siege->getRouteKey()])
            ->fillForm(['image_id' => null])->call('save')->assertHasNoFormErrors();
        app()->forgetScopedInstances();
        $this->get('/')->assertDontSee('siege_n-800.webp', false);
    }

    public function test_une_agence_depubliee_disparait_du_site(): void
    {
        // 17 agences publiées (données officielles du 12/12/2026)
        $this->get('/')->assertSee('17 <span class="hidden md:inline">agences</span>', false);
        $p = app(ParametresSite::class);
        $p->nombre_agences = null;
        $p->save();

        Agence::where('slug', 'pissy')->update(['publie' => false]);
        $this->app->forgetScopedInstances();
        $this->get('/agences')->assertDontSee('"id":"pissy"', false);
        $this->get('/')->assertSee('16 <span class="hidden md:inline">agences</span>', false);
    }

    public function test_les_jetons_des_reponses_de_la_faq_sont_remplaces(): void
    {
        $this->get('/faq')->assertOk()->assertSee('Nos 17 agences sont ouvertes du lundi au vendredi de 7h30 à 16h30 et le samedi de 8h00 à 11h30.')->assertDontSee('{agences}');
        $this->seed(ProduitSeeder::class);
        $this->get('/produits/epargne-education')->assertSee('nos 17 agences')->assertDontSee('{agences}');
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

    public function test_samedi_et_nombre_d_agences_dans_les_reglages(): void
    {
        $this->actingAs($this->compte('technique'));
        // Une seule heure du samedi : refusé
        Livewire::test(ParametresDuSite::class)->fillForm(['samedi_ouverture' => '08:00', 'samedi_fermeture' => null])->call('save')
            ->assertHasFormErrors(['samedi_fermeture']);
        // Samedi fermé, nombre d'agences calculé
        Livewire::test(ParametresDuSite::class)->fillForm(['samedi_ouverture' => null, 'samedi_fermeture' => null, 'nombre_agences' => null])
            ->call('save')->assertHasNoFormErrors();
        $this->app->forgetScopedInstances();
        $this->get('/contact')->assertSee('du lundi au vendredi de 7h30 à 16h30.')->assertDontSee('samedi de 8h00');
        $this->get('/')->assertSee('17 <span class="hidden md:inline">agences</span>', false);
        // Samedi de 9h à 13h, 20 agences annoncées
        Livewire::test(ParametresDuSite::class)->fillForm(['samedi_ouverture' => '09:00', 'samedi_fermeture' => '13:00', 'nombre_agences' => 20])
            ->call('save')->assertHasNoFormErrors();
        $this->app->forgetScopedInstances();
        $this->get('/contact')->assertSee('et le samedi de 9h00 à 13h00.');
        $this->get('/')->assertSee('20 <span class="hidden md:inline">agences</span>', false);
    }
}
