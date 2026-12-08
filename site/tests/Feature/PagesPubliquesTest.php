<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Pages du site public (maquette officielle v2) : chacune répond, avec son titre, le gabarit commun et sans lien vers un fichier .html. */
class PagesPubliquesTest extends TestCase
{
    public const PAGES = [
        '/' => 'ACEP Burkina — Votre réussite a un visage',
        '/credit' => 'Crédit — ACEP Burkina',
        '/produits/credit-tpe' => 'Crédit TPE — ACEP Burkina',
        '/epargne' => 'Épargne — ACEP Burkina',
        '/services' => 'Services — ACEP Burkina',
        '/qui-sommes-nous' => 'Qui sommes-nous — ACEP Burkina',
        '/agences' => 'Agences — ACEP Burkina',
        '/actualites' => 'Actualités — ACEP Burkina',
        '/demande' => 'Demande et suivi — ACEP Burkina',
    ];

    public function test_chaque_page_repond_avec_le_gabarit_commun(): void
    {
        foreach (self::PAGES as $chemin => $titre) {
            $reponse = $this->get($chemin)->assertOk()
                ->assertSee('<title>'.$titre, false)
                ->assertSee('id="siteHeader"', false)
                ->assertSee('id="mobile-actions"', false)
                ->assertSee('id="cb"', false);
            $this->assertDoesNotMatchRegularExpression('/href="[a-z-]+\.html/', $reponse->getContent(), "Lien vers la maquette dans $chemin");
            $this->assertDoesNotMatchRegularExpression('/src="img\//', $reponse->getContent(), "Image relative dans $chemin");
        }
    }

    public function test_le_lien_actif_du_menu_suit_la_rubrique(): void
    {
        $entete = fn (string $chemin) => str($this->get($chemin)->getContent())->between('<header', '</header>')->toString();
        $this->assertStringContainsString('aria-current="page"', $entete('/epargne'));
        $this->assertStringNotContainsString('aria-current="page"', $entete('/demande'));
    }

    public function test_aucun_script_en_ligne(): void
    {
        foreach (array_keys(self::PAGES) as $chemin) {
            $this->assertDoesNotMatchRegularExpression('/<script>(?!\s*<\/script>)/', $this->get($chemin)->getContent(), "Script en ligne dans $chemin");
        }
    }
}
