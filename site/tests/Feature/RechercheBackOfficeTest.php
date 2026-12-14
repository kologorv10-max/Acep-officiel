<?php

namespace Tests\Feature;

use App\Filament\Resources\Agences\AgenceResource;
use App\Filament\Resources\Agences\Pages\ListAgences;
use App\Filament\Resources\ConditionsTarifaires\Pages\ListConditionsTarifaires;
use App\Filament\Resources\Documents\Pages\ListDocuments;
use App\Filament\Resources\OffresEmploi\Pages\ListOffresEmploi;
use App\Filament\Resources\PagesSite\Pages\ListPagesSite;
use App\Filament\Resources\PagesSite\PageSiteResource;
use App\Filament\Resources\QuestionFaqs\Pages\ListQuestionFaqs;
use App\Models\Agence;
use App\Models\PageSite;
use App\Models\User;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Recherche du back office : recherche des listes (fonctions de Filament dont le paramètre doit s'appeler $query,
 * sinon Filament fournit une requête vide : erreur 500 constatée le 14/12/2026) et recherche globale.
 * Le cas MySQL (majuscules et accents dans les colonnes json) est vérifié par npm run controle:recherche.
 */
class RechercheBackOfficeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, ContenusSeeder::class]);
        $this->actingAs(tap(User::factory()->create(), fn (User $u) => $u->assignRole('super_admin')));
    }

    public function test_la_recherche_de_chaque_liste_fonctionne(): void
    {
        $bobo = Agence::where('ville', 'Bobo-Dioulasso')->first();
        Livewire::test(ListAgences::class)->searchTable('bobo')
            ->assertCanSeeTableRecords([$bobo])
            ->assertCanNotSeeTableRecords(Agence::where('ville', '!=', 'Bobo-Dioulasso')->get());

        foreach ([ListQuestionFaqs::class, ListConditionsTarifaires::class, ListDocuments::class, ListOffresEmploi::class, ListPagesSite::class] as $liste) {
            Livewire::test($liste)->searchTable('credit')->assertOk();
        }
    }

    public function test_recherche_globale_sur_les_agences_et_les_pages_hors_corbeille(): void
    {
        $resultats = AgenceResource::getGlobalSearchResults('bobo');
        $this->assertNotEmpty($resultats);
        $this->assertArrayHasKey('Ville', $resultats->first()->details);

        $page = PageSite::create(['slug' => 'page-recherche', 'titre' => ['fr' => 'Page introuvable ailleurs'], 'publie' => true]);
        $this->assertCount(1, PageSiteResource::getGlobalSearchResults('introuvable ailleurs'));
        $page->delete();
        $this->assertCount(0, PageSiteResource::getGlobalSearchResults('introuvable ailleurs'));
    }
}
