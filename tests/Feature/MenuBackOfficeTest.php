<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Rangement du menu du back office (14/12/2026) : « Réglages » (réglages du site) séparé de « Administration »
 * (comptes, droits, sauvegardes, journal, données personnelles) ; Textes du site sous Apparence ; Grilles des
 * simulateurs sous « Produits et services », ou entrée simple pour un compte qui ne voit pas les produits.
 */
class MenuBackOfficeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function compte(string $role): User
    {
        return tap(User::factory()->create(), fn (User $u) => $u->assignRole($role));
    }

    /** Groupes du menu affiché à cette adresse : libellé du groupe => libellés de ses entrées, dans l'ordre. */
    private function menu(User $compte, string $adresse = '/admin'): array
    {
        $html = $this->actingAs($compte)->get($adresse)->assertOk()->getContent();
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8">'.$html);
        $xpath = new DOMXPath($dom);
        $menu = [];
        foreach ($xpath->query('//*[@data-group-label]') as $groupe) {
            $entrees = [];
            foreach ($xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " fi-sidebar-item-label ")]', $groupe) as $libelle) {
                $entrees[] = trim($libelle->textContent);
            }
            $menu[$groupe->getAttribute('data-group-label')] = $entrees;
        }

        return $menu;
    }

    public function test_reglages_et_administration_separes(): void
    {
        $menu = $this->menu($this->compte('super_admin'));

        $this->assertSame(['Site web', 'Contenus', 'Apparence', 'Relation client', 'Recrutement', 'Réglages', 'Administration'], array_values(array_filter(array_keys($menu))));
        $this->assertSame(['Paramètres du site', 'Redirections'], $menu['Réglages']);
        $this->assertSame(['Utilisateurs', 'Rôles et droits', 'Sauvegardes', 'Surveillance', 'Journal des opérations', 'Données personnelles'], $menu['Administration']);
        $this->assertSame(['Menus', 'Textes du site'], $menu['Apparence']);
        // Grilles : sous-entrée de « Produits et services », visible seulement quand la rubrique est ouverte
        $this->assertNotContains('Grilles des simulateurs', $menu['Contenus']);
    }

    public function test_grilles_sous_produits_et_services(): void
    {
        $menu = $this->menu($this->compte('general'), '/admin/produits');

        $produits = array_search('Produits et services', $menu['Contenus'], true);
        $this->assertSame(['Conditions tarifaires', 'Grilles des simulateurs'], array_slice($menu['Contenus'], $produits + 1, 2));
    }

    public function test_le_role_technique_garde_les_grilles_sans_voir_les_produits(): void
    {
        $menu = $this->menu($this->compte('technique'));

        $this->assertSame(['Grilles des simulateurs'], $menu['Contenus']);
        $this->assertSame(['Paramètres du site', 'Redirections'], $menu['Réglages']);
        $this->assertContains('Utilisateurs', $menu['Administration']);
        $this->assertContains('Sauvegardes', $menu['Administration']);
    }

    public function test_le_role_communication_n_a_pas_le_groupe_administration(): void
    {
        $menu = $this->menu($this->compte('communication'));

        $this->assertArrayNotHasKey('Administration', $menu);
        $this->assertSame(['Textes du site'], array_values(array_diff($menu['Apparence'], ['Menus'])));
    }
}
