<?php

namespace Tests\Feature;

use App\Filament\Pages\ParametresDuSite;
use App\Filament\Pages\TextesDuSite;
use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Models\Menu;
use App\Models\TexteSite;
use App\Models\User;
use App\Settings\ParametresSite;
use App\Support\CouleursSite;
use App\Support\TextesSite;
use App\Support\TypographieSite;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\ProduitSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Étape 4e : Apparence › Menus, Apparence › Textes du site, couleurs du site. */
class ApparenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, ContenusSeeder::class, ProduitSeeder::class]);
    }

    private function avecRole(string $role): User
    {
        return tap(User::factory()->create(['actif' => true]))->assignRole($role);
    }

    /** HTML d'une page, relu à neuf (données du site mémorisées par requête). */
    private function page(string $chemin = '/credit'): string
    {
        $this->app->forgetScopedInstances();

        return $this->sansNonce($this->get($chemin)->assertOk()->getContent());
    }

    private function entete(string $html): string
    {
        return substr($html, strpos($html, '<header id="siteHeader"'), strpos($html, '<main id="main">') - strpos($html, '<header id="siteHeader"'));
    }

    private function pied(string $html): string
    {
        return substr($html, strpos($html, '<footer'));
    }

    // ——— Menus ———

    public function test_sans_menu_en_base_le_site_affiche_les_menus_de_depart(): void
    {
        $this->assertSame(0, Menu::count());
        $entete = $this->entete($this->page('/credit'));
        foreach (['Crédit', 'Épargne', 'Services', 'Qui sommes-nous', 'Agences', 'Actualités', 'Simuler mon crédit', 'Crédit TPE', 'Tout voir →'] as $texte) {
            $this->assertStringContainsString(e($texte), $entete, $texte);
        }
        // Lien actif de la rubrique, clés du sélecteur de langue de la maquette
        $this->assertMatchesRegularExpression('#href="'.preg_quote(url('/credit'), '#').'" class="[^"]*text-brand font-semibold[^"]*"\s+aria-current="page"#', $entete);
        $this->assertStringContainsString('data-i18n="nav.agencies"', $entete);
        $pied = $this->pied($this->page('/credit'));
        foreach (['aria-label="Épargne"', 'aria-label="ACEP"', 'Cautions et garanties', 'Crédit TPE et TPE+', 'Crédit Flash', 'Épargne Projet', 'href="'.url('/recrutements').'"', 'href="'.url('/faq').'"'] as $texte) {
            $this->assertStringContainsString($texte, $pied);
        }

        // Le seeder enregistre ces mêmes menus : rendu identique
        $avant = $this->page('/faq');
        $this->seed(MenuSeeder::class);
        $this->assertSame(5, Menu::count());   // menu principal + 4 colonnes du pied
        $this->assertSame($avant, $this->page('/faq'));
    }

    public function test_un_menu_modifie_au_back_office_change_l_en_tete_et_le_pied(): void
    {
        $this->seed(MenuSeeder::class);
        $menu = Menu::where('emplacement', 'principal')->first();
        $elements = $menu->getTranslation('elements', 'fr');
        $elements[4]['libelle'] = 'Nos {agences} agences';                     // jeton
        $elements[] = ['type' => 'lien', 'lien' => 'https://exemple.bf', 'libelle' => 'Partenaire'];
        $elements[] = ['type' => 'lien', 'lien' => 'javascript:alert(1)', 'libelle' => 'Piège'];
        $elements[5]['enfants'] = [['type' => 'page', 'page' => '/documents', 'libelle' => 'Rapports', 'description' => 'PDF à télécharger', 'icone' => 'file-text']];
        $menu->setTranslation('elements', 'fr', $elements)->save();

        $pied = Menu::where('emplacement', 'pied_3')->first();
        $pied->setTranslation('titre', 'fr', 'À propos')->setTranslation('elements', 'fr', [['type' => 'fiches', 'rubrique' => 'epargne']])->save();

        $html = $this->page('/agences');
        $entete = $this->entete($html);
        $this->assertStringContainsString('Nos 17 agences', $entete);
        $this->assertStringNotContainsString('data-i18n="nav.agencies"', $entete);   // libellé changé : plus de clé de langue
        $this->assertMatchesRegularExpression('#href="https://exemple.bf"[^>]*target="_blank" rel="noopener"#', $entete);
        $this->assertStringNotContainsString('Piège', $entete);
        $this->assertStringNotContainsString('javascript:', $entete);
        // Lien actif de /agences gardé avec le nouveau libellé ; Actualités devient un sous-menu
        $this->assertMatchesRegularExpression('#href="'.preg_quote(url('/agences'), '#').'" class="[^"]*font-semibold[^"]*"\s+aria-current="page"#', $entete);
        $this->assertStringContainsString('PDF à télécharger', $entete);
        $this->assertSame(4, substr_count($entete, 'class="dd relative"'));

        $pied = $this->pied($html);
        $this->assertStringContainsString('aria-label="À propos"', $pied);
        $this->assertStringContainsString(url('/produits/epargne-education'), $pied);   // liste automatique des fiches d'épargne
        $this->assertStringNotContainsString('Accompagnement', $pied);   // colonne remplacée
        $this->assertStringNotContainsString('Besoin d’aide ?', $pied);   // retiré, comme dans la maquette

        $this->assertFalse(Menu::lienValide('javascript:alert(1)'));
        $this->assertFalse(Menu::lienValide('//autre-site.com'));
        $this->assertTrue(Menu::lienValide('/credit#simulateur'));
        $this->assertTrue(Menu::lienValide('tel:+22625414931'));
    }

    public function test_ecran_menus_droits_et_enregistrement(): void
    {
        $this->seed(MenuSeeder::class);
        $menu = Menu::where('emplacement', 'pied_1')->first();

        $this->actingAs($this->avecRole('rh'))->get(MenuResource::getUrl())->assertForbidden();
        $this->actingAs($this->avecRole('communication'))->get(MenuResource::getUrl())->assertOk()
            ->assertSee('Menu principal')->assertSee('Pied de page : colonne 1');
        $this->assertFalse(MenuResource::canCreate());

        Livewire::test(EditMenu::class, ['record' => $menu->getRouteKey()])
            ->fillForm(['titre' => 'Nos crédits', 'elements' => [
                ['type' => 'page', 'page' => '/produits/credit-pme', 'libelle' => 'Crédit PME', 'icone' => null],
                ['type' => 'lien', 'lien' => 'javascript:alert(1)', 'libelle' => 'Piège', 'icone' => null],
            ]])
            ->call('save')
            ->assertHasFormErrors();

        Livewire::test(EditMenu::class, ['record' => $menu->getRouteKey()])
            ->fillForm(['titre' => 'Nos crédits', 'elements' => [
                ['type' => 'page', 'page' => '/produits/credit-pme', 'libelle' => 'Crédit PME', 'icone' => null],
                ['type' => 'lien', 'lien' => '/credit#simulateur', 'libelle' => 'Simuler', 'icone' => 'calculator'],
            ]])
            ->call('save')
            ->assertHasNoFormErrors();

        $menu->refresh();
        $this->assertSame('Nos crédits', $menu->getTranslation('titre', 'fr'));
        $this->assertCount(2, $menu->getTranslation('elements', 'fr'));
        $pied = $this->pied($this->page('/'));
        $this->assertStringContainsString('Nos crédits', $pied);
        $this->assertStringContainsString('data-icon="calculator"></i>Simuler', $pied);
    }

    public function test_pages_proposees_dans_un_menu(): void
    {
        $pages = Menu::pagesProposees();
        $this->assertSame('Accueil', $pages['/']);
        $this->assertSame('Fiche : Crédit TPE et TPE+', $pages['/produits/credit-tpe']);
        $this->assertArrayHasKey('/recrutements', $pages);
    }

    // ——— Textes du site ———

    public function test_les_textes_fixes_sont_releves_hors_des_pages_de_l_editeur(): void
    {
        $zones = TextesSite::zones();
        $this->assertSame('En-tête et pied de page', $zones['Aller au contenu']);
        $this->assertArrayHasKey('Être rappelé', $zones);
        $this->assertContains('Être rappelé et assistant', $zones);
        $this->assertContains('Formulaires', $zones);
        $this->assertContains('Simulateurs', $zones);
        $this->assertArrayHasKey('Votre accord est nécessaire pour traiter votre demande.', $zones);
        $this->assertArrayHasKey('Tout voir →', $zones);
        // Aucun texte des gabarits des pages reprises dans l'éditeur, du corps des fiches ni du back office
        foreach (TextesSite::occurrences() as $cle => $chemins) {
            foreach ($chemins as $chemin) {
                $this->assertDoesNotMatchRegularExpression('#resources/views/(pages|filament)/|produits/corps|partials/bandeau|partials/fiche/pieces#', $chemin, $cle);
            }
        }
    }

    public function test_un_texte_modifie_au_back_office_s_affiche_sur_le_site_puis_revient(): void
    {
        $this->assertStringContainsString('Être rappelé', $this->entete($this->page()));

        TextesSite::modifier('Être rappelé', 'Rappelez-moi');
        $this->assertSame(1, TexteSite::count());
        $entete = $this->entete($this->page());
        $this->assertStringContainsString('Rappelez-moi', $entete);
        $this->assertStringNotContainsString('>Être rappelé<', $entete);
        $this->assertTrue(TextesSite::catalogue()->firstWhere('cle', 'Être rappelé')['modifie']);

        // Texte d'origine : plus de surcharge
        TextesSite::modifier('Être rappelé', 'Être rappelé');
        $this->assertSame(0, TexteSite::count());
        $this->assertStringContainsString('Être rappelé', $this->entete($this->page()));
        $this->assertSame([':n', ':n2'], TextesSite::parametres('Voir :n2 sur :n'));
    }

    public function test_ecran_textes_du_site(): void
    {
        $this->actingAs($this->avecRole('rh'))->get(TextesDuSite::getUrl())->assertForbidden();
        $this->actingAs($this->avecRole('communication'));
        $this->get(TextesDuSite::getUrl())->assertOk()->assertSee('Textes du site');

        Livewire::test(TextesDuSite::class)
            ->searchTable('Aller au contenu')
            ->assertCanSeeTableRecords([sha1('Aller au contenu')])
            ->callTableAction('modifier', sha1('Aller au contenu'), ['fr' => 'Passer au contenu'])
            ->assertHasNoTableActionErrors();
        $this->assertStringContainsString('Passer au contenu', $this->page());
        $this->assertDatabaseHas('activity_log', ['subject_type' => TexteSite::class]);

        Livewire::test(TextesDuSite::class)
            ->searchTable('Aller au contenu')
            ->callTableAction('retablir', sha1('Aller au contenu'));
        $this->assertSame(0, TexteSite::count());
    }

    // ——— Couleurs ———

    public function test_couleurs_de_la_charte_rien_n_est_ajoute(): void
    {
        $this->assertSame('', CouleursSite::css());
        $this->assertSame([], CouleursSite::problemes(CouleursSite::PRINCIPALE, CouleursSite::SECONDAIRE));
        $this->assertStringNotContainsString('--color-brand:', $this->page());
    }

    public function test_couleurs_modifiees_appliquees_au_site_et_a_l_editeur(): void
    {
        $parametres = app(ParametresSite::class);
        $parametres->couleur_principale = '#7A1F5C';
        $parametres->couleur_secondaire = '#F28C28';
        $parametres->save();

        $html = $this->page();
        $this->assertStringContainsString('<style>:root{--color-brand:#7A1F5C;', $html);
        $this->assertStringContainsString('--color-mint:#F28C28', $html);
        $this->assertStringContainsString('<meta name="theme-color" content="#7A1F5C"', $html);
        $this->assertNotEmpty(CouleursSite::problemes('#FFD400', '#4FC9C0'));
        $this->assertSame(null, CouleursSite::normaliser('red;}body{display:none'));
    }

    public function test_ecran_couleurs_libres_signale_une_paire_peu_lisible_et_garde_la_charte_vide(): void
    {
        $this->actingAs($this->avecRole('general'));

        // Couleurs libres : une paire peu lisible est signalée dans l'aperçu, mais enregistrée
        Livewire::test(ParametresDuSite::class)
            ->fillForm(['couleur_principale' => '#FFD400', 'couleur_secondaire' => '#4FC9C0'])
            ->assertSee('Conseil de lisibilité')
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('#FFD400', app(ParametresSite::class)->refresh()->couleur_principale);

        Livewire::test(ParametresDuSite::class)
            ->fillForm(['couleur_principale' => '#1e5347', 'couleur_secondaire' => '#F2B705'])
            ->call('save')
            ->assertHasNoFormErrors();
        $parametres = app(ParametresSite::class)->refresh();
        $this->assertNull($parametres->couleur_principale);   // égale à la charte : vide
        $this->assertSame('#F2B705', $parametres->couleur_secondaire);
    }

    // ——— Tailles des textes ———

    public function test_tailles_de_la_charte_rien_n_est_ajoute(): void
    {
        $this->assertSame('', TypographieSite::css());
        $this->assertStringNotContainsString('zoom:', $this->page());
    }

    public function test_tailles_modifiees_appliquees_au_contenu_des_pages_et_a_l_editeur(): void
    {
        $parametres = app(ParametresSite::class);
        $parametres->taille_h1 = 120;
        $parametres->taille_titres = 90;
        $parametres->taille_texte = 110;
        $parametres->save();

        $html = $this->page();
        $this->assertStringContainsString('main :is(h1){zoom:1.2}', $html);
        $this->assertStringContainsString('main :is(h3, h4, h5, h6){zoom:0.9}', $html);
        // Texte : seulement les blocs « feuilles » (jamais deux zooms cumulés)
        $this->assertStringContainsString('main :is('.TypographieSite::TEXTE.'):not(:has('.TypographieSite::TEXTE.', h1, h2, h3, h4, h5, h6)){zoom:1.1}', $html);
        // Téléphone : agrandissement limité à 110 % ; H2 non réglé : rien
        $this->assertStringContainsString('@media (max-width:600px){main :is(h1){zoom:1.1}}', $html);
        $this->assertStringNotContainsString(':is(h2)', $html);
        // En-tête et pied de page hors du réglage
        $this->assertStringNotContainsString('header :is', $html);
        // Éditeur : même réglage sur tout le cadre
        $this->assertStringStartsWith('body :is(h1){zoom:1.2}', TypographieSite::css(null, 'body'));
    }

    public function test_ecran_tailles_des_textes_100_pour_cent_enregistre_vide_et_valeurs_hors_liste_refusees(): void
    {
        $this->actingAs($this->avecRole('general'));

        Livewire::test(ParametresDuSite::class)
            ->assertFormSet(['taille_h1' => 100, 'taille_texte' => 100])
            ->fillForm(['taille_h1' => 100, 'taille_h2' => 90, 'taille_titres' => 115, 'taille_texte' => 105])
            ->assertSee('Titre d’une carte')
            ->call('save')
            ->assertHasNoFormErrors();
        $parametres = app(ParametresSite::class)->refresh();
        $this->assertNull($parametres->taille_h1);
        $this->assertSame(90, $parametres->taille_h2);
        $this->assertSame(115, $parametres->taille_titres);
        $this->assertSame(105, $parametres->taille_texte);

        // Texte sous 90 % : refusé (lisibilité) ; titre à 300 % : refusé
        Livewire::test(ParametresDuSite::class)
            ->fillForm(['taille_texte' => 80, 'taille_h1' => 300])
            ->call('save')
            ->assertHasFormErrors(['taille_texte', 'taille_h1']);
        $this->assertSame(105, app(ParametresSite::class)->refresh()->taille_texte);
        $this->assertNull(TypographieSite::aEnregistrer('taille_texte', '110;}body{display:none'));
    }
}
