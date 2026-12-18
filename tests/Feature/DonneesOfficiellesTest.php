<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\GrilleSimulateur;
use App\Models\PageSite;
use App\Models\Produit;
use App\Models\QuestionFaq;
use App\Settings\ParametresSite;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\GrilleSimulateurSeeder;
use Database\Seeders\ProduitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Données officielles d'ACEP (dossier partagé, 12/12/2026) : 17 agences (fichier des coordonnées GPS + Koupéla), FAQ
 * du site, Conditions tarifaires du 06/01/2025 (épargnes, plafond du crédit, pièces à fournir), horaires et adresse
 * des réclamations ; migrations qui les appliquent à une base existante.
 */
class DonneesOfficiellesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ContenusSeeder::class, ProduitSeeder::class, GrilleSimulateurSeeder::class]);
    }

    private function migration(string $nom): object
    {
        return require database_path("migrations/$nom.php");
    }

    public function test_dix_sept_agences_dont_huit_a_ouagadougou_siege_a_zaca(): void
    {
        $this->assertSame(17, Agence::publiees()->count());
        $this->assertSame(8, Agence::publiees()->where('ville', 'Ouagadougou')->count());
        $this->assertSame(['zaca'], Agence::where('est_siege', true)->pluck('slug')->all());
        // Koupéla : citée par la FAQ, sans lien GPS dans le fichier officiel → position approximative, pas de « geo »
        $this->assertFalse(Agence::where('slug', 'koupela')->first()->gps_verifie);
        $this->assertSame(16, Agence::where('gps_verifie', true)->count());
        $this->get('/agences')->assertOk()->assertSee('Koupéla')->assertSee('Sankar-Yaar')->assertDontSee('Koulouba');
    }

    public function test_horaires_reclamations_et_faq_officielle(): void
    {
        $p = app(ParametresSite::class);
        $this->assertSame('du lundi au vendredi de 7h30 à 16h30 et le samedi de 8h00 à 11h30', $p->horairesPhrase());
        $this->assertSame('plaintes@acepburkina.com', $p->email_reclamations);
        $this->assertSame(49, QuestionFaq::publiees()->count());

        $faq = $this->get('/faq')->assertOk();
        // Réponses sur plusieurs lignes : retours à la ligne gardés ; jetons des e-mails remplacés
        $faq->assertSee('Nous avons 8 agences à Ouagadougou :<br>', false)
            ->assertSee('E-mail : plaintes@acepburkina.com')->assertSee('recrutement@acepburkina.com')
            ->assertSee('ACEP Burkina')->assertDontSee('{email_reclamations}');
    }

    public function test_epargnes_pelerinage_et_sounoogo_et_conditions_officielles(): void
    {
        $this->get('/produits/epargne-pelerinage')->assertOk()->assertSee('Épargne Pèlerinage')->assertSee('25 000 F');
        $this->get('/produits/epargne-sounoogo')->assertOk()->assertSee('6 à 12 mois');
        $this->get('/produits/epargne-logement')->assertSee('25 000 F')->assertDontSee('Dès 10 000 F');
        $this->get('/produits/credit-pme')->assertSee('Jusqu’à 200 millions de FCFA')->assertDontSee('nationalité burkinabè');
        // Pièces à fournir de la FAQ officielle (une photo, justificatif de résidence) ; plus d'acte de naissance
        $this->get('/produits/credit-tpe')->assertSee('Justificatif de résidence')->assertDontSee('3 photos')->assertDontSee('Acte de naissance');
        $this->get('/epargne')->assertSee('id="pelerinage"', false)->assertSee('id="sounoogo"', false)->assertSee('De 4 % à 8 % l’an');

        $formules = collect(GrilleSimulateur::query()->where('type', 'epargne')->latest('id')->first()->parametres['formules']);
        $this->assertSame([3.5, 3.5], $formules->whereIn('cle', ['pelerinage', 'sounoogo'])->pluck('taux')->map(fn ($t) => (float) $t)->values()->all());
        $this->get('/epargne')->assertSee('<option value="pelerinage"', false);
    }

    public function test_fiche_credit_flash_avec_les_seules_informations_officielles(): void
    {
        $this->seed([\Database\Seeders\ConditionTarifaireSeeder::class, \Database\Seeders\MenuSeeder::class]);
        $this->get('/produits/credit-flash')->assertOk()->assertSee('Crédit Flash')->assertSee('Le jour même')
            ->assertSee('6 %')->assertSee('Réservé aux clients ACEP')->assertSee('data-tarifs', false)
            ->assertDontSee('data-sim', false); // ni montant, ni durée, ni taux : pas de simulateur
        $this->get('/')->assertSee(url('/produits/credit-flash'), false);
        $this->get('/en/produits/credit-flash')->assertOk();
    }

    public function test_migration_credit_flash_sur_une_base_existante(): void
    {
        $this->seed([\Database\Seeders\ConditionTarifaireSeeder::class, \Database\Seeders\MenuSeeder::class]);
        Produit::where('slug', 'credit-flash')->forceDelete();
        \App\Models\ConditionTarifaire::where('cle', 'flash')->update(['produits' => '[]']);
        \App\Models\Redirection::create(['source' => '/portfolio/credit-flash', 'destination' => '/credit', 'code' => 301, 'actif' => true]);
        $menu = \App\Models\Menu::where('emplacement', 'pied_1')->first();
        $menu->setTranslation('elements', 'fr', collect($menu->getTranslation('elements', 'fr'))
            ->reject(fn ($e) => ($e['page'] ?? null) === '/produits/credit-flash')->values()->all())->save();

        $this->migration('2026_12_18_100000_fiche_credit_flash')->up();
        $this->migration('2026_12_18_100000_fiche_credit_flash')->up(); // rejouable

        $fiche = Produit::where('slug', 'credit-flash')->first();
        $this->assertSame(3, $fiche->ordre); // après le Crédit TPE et TPE+ et le Crédit PME
        $this->assertSame(4, Produit::where('slug', 'cautions')->value('ordre'));
        $this->assertNotEmpty($fiche->getTranslation('contenu', 'fr', false));
        $this->assertSame(['credit-flash'], \App\Models\ConditionTarifaire::where('cle', 'flash')->first()->produits);
        $this->assertSame('/produits/credit-flash', \App\Models\Redirection::where('source', '/portfolio/credit-flash')->value('destination'));
        $pages = collect($menu->fresh()->getTranslation('elements', 'fr'))->pluck('page')->all();
        $this->assertSame(1, collect($pages)->filter(fn ($p) => $p === '/produits/credit-flash')->count());
        $this->assertSame(array_search('/produits/credit-pme', $pages) + 1, array_search('/produits/credit-flash', $pages));
        $this->get('/produits/credit-flash')->assertOk()->assertSee('data-tarifs', false);
    }

    public function test_les_cinq_epargnes_specifiques_dans_le_pied_de_page_dans_l_ordre_d_acep(): void
    {
        $this->seed(\Database\Seeders\MenuSeeder::class);
        $ordre = ['epargne-education', 'epargne-projet', 'epargne-logement', 'epargne-sounoogo', 'epargne-pelerinage'];
        $this->assertSame($ordre, Produit::where('rubrique', 'epargne')->whereIn('slug', $ordre)->orderBy('ordre')->pluck('slug')->all());

        // Base d'avant : colonne Épargne avec trois épargnes spécifiques seulement, dans un autre ordre
        $menu = \App\Models\Menu::where('emplacement', 'pied_2')->first();
        $menu->setTranslation('elements', 'fr', [
            ['type' => 'page', 'page' => '/epargne', 'libelle' => 'Épargne libre'],
            ['type' => 'page', 'page' => '/produits/depot-a-terme', 'libelle' => 'Dépôt à terme'],
            ['type' => 'page', 'page' => '/produits/epargne-education', 'libelle' => 'Éducation'],
            ['type' => 'page', 'page' => '/produits/epargne-logement', 'libelle' => 'Épargne Logement'],
            ['type' => 'page', 'page' => '/produits/epargne-projet', 'libelle' => 'Épargne Projet'],
        ])->save();
        $migration = $this->migration('2026_12_18_120000_epargnes_specifiques_dans_les_menus');
        $migration->up();
        $migration->up(); // rejouable

        $elements = $menu->fresh()->getTranslation('elements', 'fr');
        $this->assertSame(['/epargne', '/produits/depot-a-terme', ...array_map(fn ($s) => "/produits/$s", $ordre)], array_column($elements, 'page'));
        $this->assertSame('Éducation', $elements[2]['libelle'], 'libellé déjà saisi gardé');
        preg_match('~<footer\b.*</footer>~s', $this->get('/')->getContent(), $pied);
        $this->assertStringContainsString('Épargne Sounoogo', $pied[0]);
        $this->assertStringContainsString('Épargne Pèlerinage', $pied[0]);
    }

    public function test_migration_credit_tpe_et_tpe_plus_sur_une_fiche(): void
    {
        $this->seed([\Database\Seeders\ConditionTarifaireSeeder::class, \Database\Seeders\MenuSeeder::class]);
        // Base d'avant : deux fiches, ligne des conditions sur la fiche TPE Plus, pied de page avec les deux
        $tpe = Produit::where('slug', 'credit-tpe')->first();
        $tpe->setTranslation('nom', 'fr', 'Crédit TPE')->save();
        tap($tpe->replicate(), fn ($copie) => $copie->forceFill(['slug' => 'credit-tpe-plus', 'publie' => true, 'ordre' => 2])->setTranslation('nom', 'fr', 'Crédit TPE Plus'))->save();
        \App\Models\ConditionTarifaire::where('cle', 'taux-tpe-plus')->update(['produits' => '["credit-tpe-plus"]']);
        $menu = \App\Models\Menu::where('emplacement', 'pied_1')->first();
        $menu->setTranslation('elements', 'fr', [
            ['type' => 'page', 'page' => '/produits/credit-tpe', 'libelle' => 'Crédit TPE'],
            ['type' => 'page', 'page' => '/produits/credit-tpe-plus', 'libelle' => 'Crédit TPE Plus'],
            ['type' => 'page', 'page' => '/produits/credit-pme', 'libelle' => 'Crédit PME'],
        ])->save();

        $migration = $this->migration('2026_12_18_130000_credit_tpe_et_tpe_plus_sur_une_fiche');
        $migration->up();
        $migration->up(); // rejouable

        $this->assertSame('Crédit TPE et TPE+', $tpe->fresh()->nom);
        $this->assertFalse(Produit::where('slug', 'credit-tpe-plus')->first()->publie);
        $this->assertSame(['credit-tpe'], \App\Models\ConditionTarifaire::where('cle', 'taux-tpe-plus')->first()->produits);
        $this->assertSame(1, \App\Models\Redirection::where('source', '/produits/credit-tpe-plus')->where('destination', '/produits/credit-tpe')->count());
        $this->assertSame([['/produits/credit-tpe', 'Crédit TPE et TPE+'], ['/produits/credit-pme', 'Crédit PME']],
            array_map(fn ($e) => [$e['page'], $e['libelle']], $menu->fresh()->getTranslation('elements', 'fr')));
        $this->get('/produits/credit-tpe-plus')->assertRedirect(url('/produits/credit-tpe'));
        $this->get('/produits/credit-tpe')->assertOk()->assertSee('15 M F');
    }

    public function test_les_migrations_mettent_a_jour_une_base_existante(): void
    {
        // État d'avant : siège à Koulouba, anciennes questions, fiche M'Roogo « dès 10 000 F », page Épargne sans Pèlerinage
        Agence::where('slug', 'zaca')->update(['est_siege' => false]);
        Agence::create(['slug' => 'koulouba', 'nom' => ['fr' => 'Koulouba'], 'ville' => 'Ouagadougou', 'quartier' => ['fr' => 'Koulouba'],
            'lat' => 12.36, 'lng' => -1.52, 'gps_verifie' => true, 'est_siege' => true, 'ordre' => 1]);
        QuestionFaq::where('question->fr', 'Quels sont vos horaires d’ouverture ?')->first()->setTranslation('question', 'fr', 'Quels sont vos horaires ?')->save();
        QuestionFaq::create(['theme' => 'credit', 'icone' => 'wallet', 'question' => ['fr' => 'Faut-il épargner avant d’emprunter ?'], 'reponse' => ['fr' => 'Non.'], 'ordre' => 99]);
        Produit::where('slug', 'epargne-logement')->first()->setTranslation('badge', 'fr', 'Dès 10 000 F')->save();
        Produit::whereIn('slug', ['epargne-pelerinage', 'epargne-sounoogo'])->forceDelete();
        $carte = '<a id="djigui" href="/produits/epargne-projet" class="group"><img src="/images/images-3.webp" class="object-[50%_22%]"><span>Épargne Projet « Djigui »</span><span><i class="ico text-[15px] text-brand" data-icon="banknote"></i>3,5 % · en 6 mois</span><span>Mon projet</span></a>';
        $tuile = '<span class="md:hidden">3 photos</span><span class="hidden md:inline">3 photos d’identité</span></span><span class="mt-0.5 hidden text-[12px] leading-tight text-muted md:block">récentes</span>';
        $page = PageSite::create(['slug' => 'epargne', 'titre' => ['fr' => 'Épargne']]);
        $page->setTranslation('html', 'fr', "<section>$carte<p>Pièces</p>$tuile</section>")->save();

        $this->migration('2026_12_12_160000_donnees_officielles_agences_faq')->up();
        $this->migration('2026_12_12_162000_conditions_officielles_produits_pages')->up();

        $this->assertFalse(Agence::where('slug', 'koulouba')->first()->publie);
        $this->assertSame(['zaca'], Agence::where('est_siege', true)->pluck('slug')->all());
        $this->assertSame(1, QuestionFaq::where('question->fr', 'Quels sont vos horaires d’ouverture ?')->count(), 'renommée, pas en double');
        $this->assertFalse(QuestionFaq::where('question->fr', 'Faut-il épargner avant d’emprunter ?')->first()->publie);
        $this->assertSame('Dès 25 000 F', Produit::where('slug', 'epargne-logement')->first()->badge);
        $this->assertTrue(Produit::where('slug', 'epargne-pelerinage')->exists());

        $html = $page->fresh()->getTranslation('html', 'fr');
        $this->assertStringContainsString('id="pelerinage" href="/produits/epargne-pelerinage"', $html);
        $this->assertStringContainsString('3,5 % · dès 10 000 F', $html);
        $this->assertStringContainsString('>Photo d’identité<', $html);
        $this->assertStringNotContainsString('3 photos', $html);

        // Rejouable : rien en double
        $this->migration('2026_12_12_162000_conditions_officielles_produits_pages')->up();
        $this->assertSame(1, substr_count($page->fresh()->getTranslation('html', 'fr'), 'id="pelerinage"'));
    }
}
