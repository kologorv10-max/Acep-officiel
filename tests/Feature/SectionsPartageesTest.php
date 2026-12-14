<?php

namespace Tests\Feature;

use App\Filament\Resources\PagesSite\Pages\EditeurPage;
use App\Filament\Resources\SectionsModeles\Pages\EditeurSection;
use App\Filament\Resources\SectionsModeles\Pages\ListSectionsModeles;
use App\Models\PageSite;
use App\Models\SectionModele;
use App\Models\User;
use App\Support\BlocsDynamiques;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

/** Groupe P3-c de doc/AUDIT_EDITEUR.md : sections partagées (« widgets globaux »), export et import des modèles. */
class SectionsPartageesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, ContenusSeeder::class]);
    }

    private function avecRole(string $role): User
    {
        return tap(User::factory()->create())->assignRole($role);
    }

    private function pageAvec(string $html, string $slug = 'campagne'): PageSite
    {
        $page = PageSite::create(['slug' => $slug, 'titre' => ['fr' => ucfirst($slug)]]);
        $page->enregistrerBrouillon('fr', $html, '', []);
        $page->publier('fr');

        return $page;
    }

    public function test_section_partagee_affichee_et_mise_a_jour_partout(): void
    {
        $section = SectionModele::create(['nom' => 'Bandeau Tabaski', 'partage' => true,
            'html' => '<section id="ib1"><h2>Offre Tabaski</h2><p>Appelez le {telephone}.</p><a href="/agences">Nos agences</a><div data-acep-bloc="chiffres"></div></section>',
            'css' => '#ib1{padding:3rem}']);
        $this->assertSame('<div data-acep-bloc="section" data-section="'.$section->id.'"></div>', $section->pourEditeur()['contenu']);
        $this->assertStringStartsWith('<style>#ib1{padding:3rem}</style><section', $section->pourEditeur()['copie']);

        $this->pageAvec('<section><h1>Campagne</h1></section>'.$section->repere());
        $this->pageAvec('<section><h1>Crédit</h1></section>'.$section->repere(), 'autre');

        $this->get('/campagne')->assertOk()->assertSee('Offre Tabaski')->assertSee('#ib1{padding:3rem}', false)
            ->assertDontSee('{telephone}')->assertDontSee('data-acep-bloc', false)->assertSee('+100 Mds');
        $this->assertSame(['Page : Campagne', 'Page : Autre'], $section->utilisations());

        // Modifiée une fois : à jour sur les deux pages ; en anglais, liens préfixés /en
        $section->update(['html' => '<section><h2>Offre Tabaski prolongée</h2><a href="/agences">Nos agences</a></section>']);
        $this->get('/campagne')->assertSee('Offre Tabaski prolongée');
        $this->get('/autre')->assertSee('Offre Tabaski prolongée');

        // Plus partagée, inconnue : rien (jamais une autre section)
        $this->assertSame('', trim(BlocsDynamiques::rendre('section', ['section' => '999'])));
        $this->assertSame('', trim(BlocsDynamiques::rendre('section', ['section' => 'abc'])));
        $libre = SectionModele::create(['nom' => 'Libre', 'html' => '<section><p>Libre</p></section>']);
        $this->assertSame('', trim(BlocsDynamiques::rendre('section', ['section' => (string) $libre->id])));
    }

    public function test_section_qui_se_contient_elle_meme(): void
    {
        $a = SectionModele::create(['nom' => 'A', 'partage' => true, 'html' => '<section><p>Texte A</p></section>']);
        $b = SectionModele::create(['nom' => 'B', 'partage' => true, 'html' => '<section><p>Texte B</p>'.$a->repere().'</section>']);
        $a->update(['html' => '<section><p>Texte A</p>'.$b->repere().'</section>']);

        $html = BlocsDynamiques::rendre('section', ['section' => (string) $a->id]);
        $this->assertSame(1, substr_count($html, 'Texte A'));
        $this->assertSame(1, substr_count($html, 'Texte B'));
    }

    public function test_editeur_de_section_et_enregistrement(): void
    {
        $section = SectionModele::create(['nom' => 'Bandeau', 'partage' => true, 'html' => '<section><p>Avant</p></section>']);
        $this->pageAvec($section->repere());

        $this->actingAs($this->avecRole('rh'));
        $this->postJson(route('sections-modeles.contenu', $section), ['html' => '<section><p>X</p></section>', 'css' => ''])->assertForbidden();

        $this->actingAs($this->avecRole('communication'));
        $this->get('/admin/sections-modeles/'.$section->id.'/editeur')->assertOk()->assertSee('Enregistrer (toutes les pages)')->assertDontSee('data-commande="acep-publier"', false)->assertDontSee('mountAction(\'versions\')', false);
        $config = Livewire::test(EditeurSection::class, ['record' => $section->id])->instance()->configurationEditeur();
        $this->assertSame(route('sections-modeles.contenu', $section), $config['enregistrement']);
        $this->assertStringContainsString('<p>Avant</p>', $config['html']);
        // Jamais elle-même dans ses blocs
        $this->assertNotContains('modele-'.$section->id, array_column($config['sectionsModeles'], 'id'));

        $this->postJson(route('sections-modeles.contenu', $section), ['html' => '<section><p onclick="x()">Après</p>'.$section->repere().'</section>', 'css' => '#a{color:red}'])
            ->assertOk()->assertJsonPath('message', fn ($m) => str_contains($m, 'le contenu qui l’utilise est à jour'));
        $section->refresh();
        $this->assertStringNotContainsString('onclick', $section->html);
        $this->assertStringNotContainsString('data-section', $section->html);
        $this->get('/campagne')->assertSee('Après');
        $this->postJson(route('sections-modeles.contenu', $section), ['html' => '', 'css' => ''])->assertUnprocessable();

        // Enregistrée comme partagée depuis une page ; les éditeurs savent ouvrir son éditeur
        $this->postJson(route('sections-modeles.enregistrer'), ['nom' => 'Pied commun', 'partage' => true, 'html' => '<section><p>Pied</p></section>'])
            ->assertOk()->assertJsonPath('bloc.partage', true)->assertJsonPath('message', fn ($m) => str_contains($m, 'toutes les pages'));
        $page = PageSite::firstOrFail();
        $configPage = Livewire::test(EditeurPage::class, ['record' => $page->id])->instance()->configurationEditeur();
        $this->assertStringContainsString('/admin/sections-modeles/__ID__/editeur', $configPage['editeurSection']);
        $this->assertArrayHasKey('section', $configPage['blocsDynamiques']);
    }

    public function test_section_partagee_utilisee_ni_supprimee_ni_rendue_libre(): void
    {
        $section = SectionModele::create(['nom' => 'Bandeau', 'partage' => true, 'html' => '<section><p>B</p></section>']);
        $this->pageAvec($section->repere());
        $this->actingAs($this->avecRole('communication'));

        Livewire::test(ListSectionsModeles::class)->callTableAction('delete', $section);
        $this->assertModelExists($section);
        Livewire::test(ListSectionsModeles::class)->callTableAction('edit', $section, data: ['nom' => 'Bandeau renommé', 'partage' => false]);
        $this->assertTrue($section->refresh()->partage);
        $this->assertSame('Bandeau renommé', $section->nom);

        // Plus utilisée : supprimable
        PageSite::query()->get()->each->forceDelete();
        Livewire::test(ListSectionsModeles::class)->callTableAction('delete', $section);
        $this->assertModelMissing($section);
    }

    public function test_export_et_import_des_modeles(): void
    {
        $partagee = SectionModele::create(['nom' => 'Bandeau', 'partage' => true, 'description' => 'Haut de page', 'html' => '<section><p>B</p></section>', 'css' => '#x{color:red}']);
        $page = SectionModele::create(['nom' => 'Page campagne', 'genre' => 'page', 'html' => '<section><h2>C</h2>'.$partagee->repere().'</section>']);
        $json = SectionModele::exporter([$partagee, $page]);
        $donnees = json_decode($json, true);
        $this->assertSame('acep-modeles', $donnees['format']);
        $this->assertSame(['nom', 'genre', 'partage', 'description', 'html', 'css'], array_keys($donnees['modeles'][0]));

        // Import : ajoutés, noms existants suivis de « (importé) », repères de sections d'un autre site retirés, nettoyés
        $donnees['modeles'][] = ['nom' => '<b>Nouveau</b>', 'html' => '<section><p onclick="x()">N</p><script>alert(1)</script></section>'];
        $this->assertSame(3, SectionModele::importer(json_encode($donnees)));
        $importee = SectionModele::where('nom', 'Page campagne (importé)')->firstOrFail();
        $this->assertSame('page', $importee->genre);
        $this->assertStringNotContainsString('data-acep-bloc="section"', $importee->html);
        $this->assertTrue(SectionModele::where('nom', 'Bandeau (importé)')->value('partage'));
        $nouveau = SectionModele::where('nom', 'Nouveau')->firstOrFail();
        $this->assertStringNotContainsString('onclick', $nouveau->html);
        $this->assertStringNotContainsString('<script', $nouveau->html);

        foreach (['', '{"format":"autre","modeles":[]}', '{"format":"acep-modeles","modeles":[{"nom":"","html":"<p>x</p>"}]}'] as $mauvais) {
            try {
                SectionModele::importer($mauvais);
                $this->fail('Import accepté : '.$mauvais);
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        // Écran : import par fichier
        $this->actingAs($this->avecRole('communication'));
        Livewire::test(ListSectionsModeles::class)->callTableAction('exporter', $partagee)->assertFileDownloaded('modele-bandeau.json');
        $avant = SectionModele::count();
        Livewire::test(ListSectionsModeles::class)
            ->callAction('importer', data: ['fichier' => UploadedFile::fake()->createWithContent('modeles.json', SectionModele::exporter([$partagee]))])
            ->assertHasNoActionErrors();
        $this->assertSame($avant + 1, SectionModele::count());
    }
}
