<?php

namespace Tests\Feature;

use App\Filament\Resources\Partenaires\Pages\CreatePartenaire;
use App\Filament\Resources\Partenaires\Pages\EditPartenaire;
use App\Filament\Resources\Partenaires\Pages\ListPartenaires;
use App\Models\PageSite;
use App\Models\Partenaire;
use App\Models\User;
use App\Support\BlocsDynamiques;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * Partenaires (14/12/2026) : logos de l'accueil (bandeau, partenaires « Affiché sur l'accueil ») et de Qui sommes-nous
 * (cartes, tous les partenaires publiés), gérés dans Contenus › Partenaires et affichés par le bloc de données.
 */
class PartenairesTest extends TestCase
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

    /** Noms (texte alternatif) des logos de partenaires d'une page, dans l'ordre. */
    private function logos(string $chemin): array
    {
        preg_match_all('#<img src="[^"]*(?:/partenaires/)[^"]*" alt="([^"]*)"#', $this->get($chemin)->assertOk()->getContent(), $m);

        return array_map(fn ($n) => html_entity_decode($n, ENT_QUOTES), $m[1]);
    }

    public function test_les_9_partenaires_d_origine_sont_charges_et_affiches_comme_avant(): void
    {
        $this->assertSame(9, Partenaire::count());
        $sept = ['IFC', 'Proparco', 'FMO', 'BEI', 'Triple Jump', 'Grameen Crédit Agricole', 'Incofin'];
        $this->assertSame($sept, $this->logos('/'));
        $this->assertSame([...$sept, 'Symbiotics', 'SGBF'], $this->logos('/qui-sommes-nous'));
        $this->assertStringContainsString('images/partenaires/ifc.webp', $this->get('/')->getContent());
    }

    public function test_un_partenaire_modifie_suit_sur_le_site(): void
    {
        Partenaire::where('nom', 'FMO')->update(['publie' => false]);
        Partenaire::where('nom', 'SGBF')->update(['accueil' => true, 'ordre' => 0, 'lien' => 'https://www.societegenerale.bf']);
        Partenaire::where('nom', 'IFC')->update(['lien' => 'javascript:alert(1)']);

        $this->assertSame(['SGBF', 'IFC', 'Proparco', 'BEI', 'Triple Jump', 'Grameen Crédit Agricole', 'Incofin'], $this->logos('/'));
        $this->assertNotContains('FMO', $this->logos('/qui-sommes-nous'));
        $html = $this->get('/qui-sommes-nous')->getContent();
        $this->assertStringContainsString('href="https://www.societegenerale.bf" target="_blank" rel="noopener"', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_aucun_partenaire_publie_aucune_liste(): void
    {
        Partenaire::query()->update(['publie' => false]);
        $this->assertSame('', trim(BlocsDynamiques::rendre('partenaires', ['presentation' => 'cartes'])));
    }

    public function test_migration_des_pages_deja_dans_l_editeur(): void
    {
        $liste = '<ul class="grid"><li><img src="/images/partenaires/ifc.webp" alt="IFC"></li></ul>';
        $page = PageSite::create(['slug' => 'qui-sommes-nous', 'titre' => ['fr' => 'Qui sommes-nous'], 'publie' => true]);
        $page->forceFill([
            'html' => ['fr' => '<section><h3>Ils nous accompagnent</h3>'.$liste.'<ul><li>Autre</li></ul></section>'],
            'brouillon_html' => ['fr' => '<section>'.$liste.'</section>'], 'brouillon_projet' => ['fr' => '{"x":1}'],
        ])->save();

        $migration = require database_path('migrations/2026_12_14_181000_partenaires_dans_les_pages.php');
        $migration->up();
        $migration->up(); // rejouable

        $page->refresh();
        $repere = BlocsDynamiques::repere('partenaires', ['presentation' => 'cartes', 'selection' => 'tous']);
        $this->assertSame('<section><h3>Ils nous accompagnent</h3>'.$repere.'<ul><li>Autre</li></ul></section>', $page->getTranslation('html', 'fr'));
        $this->assertSame('<section>'.$repere.'</section>', $page->getTranslation('brouillon_html', 'fr'));
        $this->assertEmpty($page->getTranslation('brouillon_projet', 'fr', false));
    }

    public function test_ecran_creation_modification_et_journal(): void
    {
        Storage::fake('public');
        $this->actingAs($this->compte('communication'));

        Livewire::test(ListPartenaires::class)->assertOk()->assertCanSeeTableRecords(Partenaire::all());

        Livewire::test(CreatePartenaire::class)
            ->fillForm(['nom' => 'Banque essai', 'lien' => 'http://non-securise.bf', 'nouveau_logo' => UploadedFile::fake()->image('logo.png', 300, 100)])
            ->call('create')->assertHasFormErrors(['lien' => 'regex']);

        Livewire::test(CreatePartenaire::class)
            ->fillForm(['nom' => 'Banque essai', 'lien' => 'https://banque.bf', 'nouveau_logo' => UploadedFile::fake()->image('logo.png', 300, 100)])
            ->call('create')->assertHasNoFormErrors();
        $p = Partenaire::where('nom', 'Banque essai')->firstOrFail();
        $this->assertSame(10, $p->ordre);
        $this->assertStringStartsWith('partenaires/', $p->logo);
        Storage::disk('public')->assertExists($p->logo);
        $ancien = $p->logo;

        // Modification sans nouveau logo : logo gardé ; avec un nouveau : l'ancien fichier est effacé
        Livewire::test(EditPartenaire::class, ['record' => $p->id])->fillForm(['nom' => 'Banque essai 2'])->call('save')->assertHasNoFormErrors();
        $this->assertSame($ancien, $p->refresh()->logo);
        Livewire::test(EditPartenaire::class, ['record' => $p->id])->fillForm(['nouveau_logo' => UploadedFile::fake()->image('autre.png', 300, 100)])->call('save')->assertHasNoFormErrors();
        $this->assertNotSame($ancien, $p->refresh()->logo);
        Storage::disk('public')->assertMissing($ancien);

        $this->assertContains('Banque essai 2', $this->logos('/qui-sommes-nous'));
        $this->assertTrue(Activity::where('subject_type', Partenaire::class)->where('subject_id', $p->id)->exists());

        // Suppression : fichier déposé effacé ; un logo d'origine du site n'est jamais effacé
        $p->delete();
        Storage::disk('public')->assertMissing($p->logo);
        Partenaire::where('nom', 'IFC')->first()->delete();
        $this->assertFileExists(public_path('images/partenaires/ifc.webp'));
    }

    public function test_droits(): void
    {
        foreach (['general' => 200, 'communication' => 200, 'technique' => 403, 'reclamations' => 403, 'rh' => 403] as $role => $code) {
            $this->actingAs($this->compte($role))->get('/admin/partenaires')->assertStatus($code);
        }
    }
}
