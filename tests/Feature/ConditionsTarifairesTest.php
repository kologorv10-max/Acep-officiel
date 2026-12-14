<?php

namespace Tests\Feature;

use App\Filament\Resources\ConditionsTarifaires\Pages\CreateConditionTarifaire;
use App\Filament\Resources\ConditionsTarifaires\Pages\EditConditionTarifaire;
use App\Filament\Resources\ConditionsTarifaires\Pages\ListConditionsTarifaires;
use App\Models\ConditionTarifaire;
use App\Models\GrilleSimulateur;
use App\Models\PageSite;
use App\Models\Produit;
use App\Models\User;
use App\Settings\ParametresSite;
use App\Support\BlocsDynamiques;
use Database\Seeders\ConditionTarifaireSeeder;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\GrilleSimulateurSeeder;
use Database\Seeders\ProduitSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * Conditions tarifaires (13/12/2026) : lignes du PDF signé saisies une fois (écran Contenus › Conditions tarifaires),
 * affichées dans les rubriques Crédit, Épargne, Services, sur les fiches concernées et en entier sur
 * /conditions-tarifaires ; taux du crédit repris de la grille du simulateur ; migration pour une base existante.
 */
class ConditionsTarifairesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, ContenusSeeder::class, ProduitSeeder::class, ConditionTarifaireSeeder::class, GrilleSimulateurSeeder::class]);
    }

    private function compte(string $role): User
    {
        return tap(User::factory()->create())->assignRole($role);
    }

    /** Texte d'un tableau (data-tarifs) d'une page, balises retirées. */
    private function tableau(string $html, string $tableau): string
    {
        $this->assertMatchesRegularExpression('/data-tarifs="'.$tableau.'"/', $html, "Tableau $tableau absent");
        preg_match('/data-tarifs="'.$tableau.'".*?<\/table>/s', $html, $m);

        return preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($m[0]), ENT_QUOTES | ENT_HTML5));
    }

    public function test_les_44_conditions_du_document_signe_sont_chargees_une_fois(): void
    {
        $this->assertSame(44, ConditionTarifaire::count());
        $this->assertSame(['compte' => 9, 'credit' => 13, 'epargne_terme' => 3, 'epargne_specifique' => 5, 'cautions' => 4, 'bareme' => 5, 'attestations' => 3, 'mobile' => 2],
            collect(ConditionTarifaire::TABLEAUX)->map(fn ($t, $cle) => ConditionTarifaire::where('tableau', $cle)->count())->all());
        // Rejouable : une ligne modifiée ou supprimée n'est ni recréée ni écrasée
        ConditionTarifaire::where('cle', 'livret')->delete();
        $this->seed(ConditionTarifaireSeeder::class);
        $this->assertSame(43, ConditionTarifaire::count());
    }

    public function test_page_complete_et_rubriques(): void
    {
        $complete = $this->get('/conditions-tarifaires')->assertOk()->getContent();
        foreach (array_keys(ConditionTarifaire::TABLEAUX) as $tableau) {
            $this->tableau($complete, $tableau);
        }
        $this->assertStringContainsString('4 237 F CFA', $this->tableau($complete, 'compte'));
        $this->assertStringContainsString('en vigueur depuis le 6 janvier 2025', $complete);

        $credit = $this->get('/credit')->assertOk()->getContent();
        $this->assertStringContainsString('Nos conditions de crédit', $credit);
        $this->assertStringNotContainsString('data-tarifs="compte"', $credit);
        $epargne = $this->get('/epargne')->assertOk()->getContent();
        $this->assertStringContainsString('M’Beog Neere', $this->tableau($epargne, 'epargne_specifique'));
        $this->assertStringContainsString('100 000 F CFA', $this->tableau($epargne, 'epargne_terme'));
        $services = $this->get('/services')->assertOk()->getContent();
        foreach (['compte', 'attestations', 'mobile'] as $tableau) {
            $this->tableau($services, $tableau);
        }
        $this->assertStringContainsString('href="'.url('/conditions-tarifaires').'"', $services);
    }

    public function test_les_taux_du_credit_suivent_la_grille_du_simulateur(): void
    {
        $credit = $this->tableau($this->get('/credit')->getContent(), 'credit');
        $this->assertStringContainsString('Crédit TPE (dégressif) 1,7867 %', $credit);
        $this->assertStringContainsString('crédit sur 3 mois 0,25 %', $credit);
        $this->assertStringContainsString('Crédit PME (dégressif) 1,483 %', $credit);
        $this->assertStringNotContainsString('{', $credit);

        // Grille en vigueur modifiée : les tableaux suivent sans rien ressaisir
        $grille = GrilleSimulateur::enVigueur(\App\Enums\TypeGrille::Credit);
        $grille->update(['parametres' => ['taux_mensuel_pme' => 1.4] + $grille->parametres]);
        app()->forgetScopedInstances(); // données lues une fois par requête (nouvelle requête)
        $this->assertStringContainsString('Crédit PME (dégressif) 1,4 %', $this->tableau($this->get('/credit')->getContent(), 'credit'));
    }

    public function test_chaque_fiche_affiche_ses_conditions(): void
    {
        $cautions = $this->get('/produits/cautions')->assertOk()->getContent();
        $this->assertStringContainsString('50 000 000 F CFA', $this->tableau($cautions, 'cautions'));
        $this->assertStringContainsString('2,75 %', $this->tableau($cautions, 'bareme'));
        $this->assertStringNotContainsString('data-tarifs="credit"', $cautions);

        $pme = $this->get('/produits/credit-pme')->getContent();
        $lignes = $this->tableau($pme, 'credit');
        $this->assertStringContainsString('1,483 %', $lignes);
        $this->assertStringNotContainsString('Crédit TPE (dégressif)', $lignes);

        $this->assertStringContainsString('Pèlerinage', $this->tableau($this->get('/produits/epargne-pelerinage')->getContent(), 'epargne_specifique'));
        $attestations = $this->get('/produits/attestations')->getContent();
        $this->assertStringContainsString('2 119 F CFA', $this->tableau($attestations, 'compte'));
        $this->assertStringContainsString('25 000 F CFA', $this->tableau($attestations, 'attestations'));

        // Fiche dont toutes les lignes sont masquées : pas d'encadré vide
        ConditionTarifaire::whereJsonContains('produits', 'sms-banking')->update(['publie' => false]);
        app()->forgetScopedInstances();
        $this->assertSame('', trim(BlocsDynamiques::rendre('conditions-tarifaires', ['produit' => 'sms-banking'])));
    }

    public function test_droits_modification_journal_et_date(): void
    {
        foreach (['general' => 200, 'communication' => 200, 'rh' => 403, 'technique' => 403] as $role => $statut) {
            $this->actingAs($this->compte($role))->get('/admin/conditions-tarifaires')->assertStatus($statut);
        }

        $this->actingAs($this->compte('communication'));
        $livret = ConditionTarifaire::where('cle', 'livret')->first();
        Livewire::test(EditConditionTarifaire::class, ['record' => $livret->getRouteKey()])
            ->fillForm(['valeur' => '600 F CFA'])->call('save')->assertHasNoFormErrors();
        app()->forgetScopedInstances();
        $this->assertStringContainsString('Coût du livret 600 F CFA', $this->tableau($this->get('/services')->getContent(), 'compte'));
        $this->assertTrue(Activity::where('subject_type', ConditionTarifaire::class)->where('subject_id', $livret->id)->exists());

        // Ligne masquée : retirée de tous les tableaux
        $livret->update(['publie' => false]);
        app()->forgetScopedInstances();
        $this->assertStringNotContainsString('Coût du livret', $this->get('/conditions-tarifaires')->getContent());

        // Nouvelle ligne d'une fiche : dans sa rubrique et sur la fiche
        Livewire::test(CreateConditionTarifaire::class)
            ->fillForm(['tableau' => 'mobile', 'libelle' => 'Retrait via Orange Money', 'valeur' => '1 %', 'produits' => ['mobile-money'], 'publie' => true])
            ->call('create')->assertHasNoFormErrors();
        app()->forgetScopedInstances();
        $this->assertStringContainsString('Retrait via Orange Money', $this->tableau($this->get('/produits/mobile-money')->getContent(), 'mobile'));
        $this->assertStringContainsString('Retrait via Orange Money', $this->tableau($this->get('/services')->getContent(), 'mobile'));

        // Date d'entrée en vigueur (journalisée comme les Réglages)
        Livewire::test(ListConditionsTarifaires::class)->callAction('date', ['date' => '2026-02-01']);
        $this->assertSame('2026-02-01', app(ParametresSite::class)->tarifs_en_vigueur);
        app()->forgetScopedInstances();
        $this->assertStringContainsString('en vigueur depuis le 1 février 2026', $this->get('/credit')->getContent());
        $this->assertTrue(Activity::where('log_name', 'parametres')->exists());
    }

    public function test_migration_ajoute_les_encadres_aux_contenus_existants(): void
    {
        $this->seed(\Database\Seeders\ContenusEditeurSeeder::class); // fiches écrites dans l'éditeur
        $page = PageSite::reprendre('credit', publier: true);
        $fiche = Produit::where('slug', 'cautions')->first();
        // Contenus d'avant l'encadré : repère retiré
        $sans = fn (string $html) => preg_replace('/\s*<div data-acep-bloc="conditions-tarifaires"[^>]*><\/div>/', '', $html);
        $page->setTranslation('html', 'fr', $sans($page->getTranslation('html', 'fr')))
            ->setTranslation('brouillon_html', 'fr', $sans($page->getTranslation('brouillon_html', 'fr')))
            ->setTranslation('brouillon_projet', 'fr', '{"pages":[]}')->saveQuietly();
        $fiche->setTranslation('contenu', 'fr', $sans($fiche->getTranslation('contenu', 'fr')))->saveQuietly();
        $this->assertStringNotContainsString('conditions-tarifaires', $page->fresh()->getTranslation('html', 'fr'));

        $migration = require database_path('migrations/2026_12_13_130000_conditions_tarifaires_dans_les_pages.php');
        $migration->up();
        $migration->up();

        $html = $page->fresh()->getTranslation('html', 'fr');
        $this->assertSame(1, substr_count($html, 'data-acep-bloc="conditions-tarifaires"'));
        $this->assertLessThan(strpos($html, 'data-acep-bloc="simulateur-rapide"'), strpos($html, 'data-acep-bloc="conditions-tarifaires"'));
        $this->assertNull($page->fresh()->getTranslation('brouillon_projet', 'fr', false) ?: null, 'projet vidé : l’éditeur repart du HTML');
        $this->assertSame(1, substr_count($fiche->fresh()->getTranslation('contenu', 'fr'), 'data-produit="cautions"'));
        $this->assertStringContainsString('Nos conditions de crédit', $this->get('/credit')->getContent());
    }
}
