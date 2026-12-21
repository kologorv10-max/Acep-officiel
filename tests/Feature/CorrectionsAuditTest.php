<?php

namespace Tests\Feature;

use App\Filament\Resources\Demandes\DemandeResource;
use App\Filament\Resources\Demandes\Pages\ListDemandes;
use App\Filament\Resources\ImagesSite\Pages\CreateImageSite;
use App\Models\Demande;
use App\Models\ImageSite;
use App\Models\QuestionFaq;
use App\Models\User;
use App\Support\Jetons;
use App\Support\Telephone;
use App\Support\TraductionContenus;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Corrections de l'audit du 19/12/2026 (AUDIT_UX_ACEP.md) : téléphones, fichiers, médiathèque, textes, traductions. */
class CorrectionsAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function compte(string $role): User
    {
        return tap(User::factory()->create())->assignRole($role);
    }

    public function test_telephones_une_seule_forme_enregistree(): void
    {
        foreach (['70123456', '70 12 34 56', '+226 70 12 34 56', '0022670123456', '+226 +226 70-12-34-56', '(226) 70.12.34.56'] as $saisie) {
            $this->assertSame('+226 70 12 34 56', Telephone::normaliser($saisie), $saisie);
        }
        $this->assertSame('+33612345678', Telephone::normaliser('+33 6 12 34 56 78'));
        foreach (['--------', '7012345', '701234567', '+226 7012345', '70 12 34 5x', '', null, '+12'] as $saisie) {
            $this->assertNull(Telephone::normaliser($saisie), (string) $saisie);
        }
    }

    public function test_un_numero_se_retrouve_avec_ou_sans_espaces(): void
    {
        $demande = Demande::create(['type' => 'rappel', 'nom' => 'Essai', 'telephone' => '+226 70 12 34 56']);
        $autre = Demande::create(['type' => 'rappel', 'nom' => 'Autre', 'telephone' => '+226 76 00 00 00']);
        $this->actingAs($this->compte('reclamations'));

        foreach (['70123456', '+22670123456', '70 12 34 56', '123456'] as $recherche) {
            Livewire::test(ListDemandes::class)->searchTable($recherche)
                ->assertCanSeeTableRecords([$demande])->assertCanNotSeeTableRecords([$autre]);
        }
        $this->assertCount(1, DemandeResource::getGlobalSearchResults('70123456'));
    }

    public function test_une_photo_ajoutee_dans_medias_est_publique_et_garde_son_nom(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        Storage::fake('public');
        $this->actingAs($this->compte('communication'));

        Livewire::test(CreateImageSite::class)
            ->fillForm(['image' => UploadedFile::fake()->image('marche-de-kaya.jpg', 900, 600)])
            ->call('create')->assertHasNoFormErrors();

        $media = ImageSite::sole()->getFirstMedia('image');
        $this->assertSame(['public', 'public'], [$media->disk, $media->conversions_disk]);
        $this->assertStringContainsString('marche-de-kaya', $media->file_name);
        Storage::disk('public')->assertExists($media->id.'/'.$media->file_name);
    }

    /** Un fichier de 5 Mo annoncé par les formulaires doit passer les limites de PHP, en module d'Apache comme en FPM. */
    public function test_les_limites_de_php_couvrent_les_tailles_annoncees(): void
    {
        preg_match_all('/php_value (\w+) (\w+)/', File::get(public_path('.htaccess')), $apache, PREG_SET_ORDER);
        $fpm = parse_ini_file(public_path('.user.ini'));
        $this->assertSame($fpm, collect($apache)->pluck(2, 1)->all());
        $this->assertSame(['20M', '64M'], [$fpm['upload_max_filesize'], $fpm['post_max_size']]);
        $this->assertContains('max:20480', config('livewire.temporary_file_upload.rules'));
    }

    public function test_la_faq_renvoie_aux_conditions_tarifaires(): void
    {
        $this->seed(ContenusSeeder::class);
        $reponses = QuestionFaq::all()->map(fn ($q) => $q->getTranslation('reponse', 'fr'));
        $this->assertCount(3, $reponses->filter(fn ($r) => str_contains($r, '(/conditions-tarifaires)')));
        $this->assertEmpty($reponses->filter(fn ($r) => str_contains($r, 'frais de tenue de compte')));

        $this->get('/faq')->assertOk()->assertSee('<a href="'.url('/conditions-tarifaires').'" class="font-semibold underline">conditions tarifaires</a>', false)
            ->assertDontSee('[conditions tarifaires]');
        $this->assertSame('voir nos conditions tarifaires', Jetons::texte('voir nos [conditions tarifaires](/conditions-tarifaires)'));
        // Adresse extérieure ou balise : jamais un lien
        $this->assertStringNotContainsString('<a', Jetons::echapper('[x](//pirate.com) [y](javascript:alert) <a href="#">z</a>'));
    }

    public function test_pourcentages_au_format_anglais(): void
    {
        $t = new TraductionContenus([]);
        $this->assertSame(['3.5%', '4%', '—', '10 000', '{taux_credit_tpe}'], array_map($t->texte(...), ['3,5 %', '4 %', '—', '10 000', '{taux_credit_tpe}']));
    }

    public function test_page_403_en_francais_avec_retour_et_deconnexion(): void
    {
        $this->actingAs($this->compte('rh'))->get('/admin/demandes')->assertForbidden()
            ->assertSee('Accès refusé')->assertSee('Retour au tableau de bord')->assertSee('/admin/logout')->assertDontSee('Forbidden');
        // Compte désactivé : pas de lien vers un tableau de bord refusé
        $this->actingAs(tap($this->compte('rh'))->update(['actif' => false]))->get('/admin')->assertForbidden()
            ->assertDontSee('Retour au tableau de bord')->assertSee('Changer de compte');
    }

    /** Aucune clé brute à l'écran : toute clé anglaise des bibliothèques utilisées a son texte français. */
    public function test_traductions_francaises_completes(): void
    {
        app()->setLocale('fr');
        $manquantes = [];
        $dossiers = collect(app('translator')->getLoader()->namespaces())
            ->filter(fn ($d, $ns) => str_starts_with($ns, 'filament') && $ns !== 'filament-shield' && is_dir("$d/en"));
        foreach ($dossiers as $ns => $dossier) {
            foreach (File::allFiles("$dossier/en") as $fichier) {
                $groupe = str_replace(['\\', '.php'], ['/', ''], $fichier->getRelativePathname());
                foreach (Arr::dot(require $fichier->getPathname()) as $cle => $texte) {
                    if (is_string($texte) && trans("$ns::$groupe.$cle") === "$ns::$groupe.$cle") {
                        $manquantes[] = "$ns::$groupe.$cle";
                    }
                }
            }
        }
        // Pas de lang/fr/pagination.php : sous Windows, __('Pagination') y lirait un tableau (nom de fichier sans casse)
        foreach (['auth', 'passwords', 'validation'] as $groupe) {
            foreach (Arr::dot(require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/$groupe.php")) as $cle => $texte) {
                if (is_string($texte) && ! str_starts_with($cle, 'custom.') && trans("$groupe.$cle") === "$groupe.$cle") {
                    $manquantes[] = "$groupe.$cle";
                }
            }
        }
        $this->assertSame([], $manquantes);
    }
}
