<?php

namespace Tests\Feature;

use App\Enums\StatutDemande;
use App\Filament\Resources\Agences\Pages\EditAgence;
use App\Filament\Resources\Articles\Pages\EditeurArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\Resources\Candidatures\Pages\ViewCandidature;
use App\Filament\Resources\Demandes\Pages\ListDemandes;
use App\Filament\Resources\Demandes\Pages\ViewDemande;
use App\Filament\Resources\ImagesSite\Pages\ListImagesSite;
use App\Filament\Resources\OffresEmploi\Pages\ListOffresEmploi;
use App\Models\Agence;
use App\Models\Article;
use App\Models\Candidature;
use App\Models\Demande;
use App\Models\ImageSite;
use App\Models\OffreEmploi;
use App\Models\User;
use App\Support\NettoyageHtml;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/** Corrections de l'audit du 19/12/2026 : traitement des dossiers, exports, suppressions, publication en lot, historique. */
class TraitementDossiersAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function compte(string $role, array $champs = []): User
    {
        return tap(User::factory()->create($champs))->assignRole($role);
    }

    private function demande(array $champs = []): Demande
    {
        return Demande::create($champs + ['type' => 'rappel', 'nom' => 'Essai', 'telephone' => '+226 70 12 34 56']);
    }

    private function article(array $brouillons): Article
    {
        $article = Article::create(['slug' => 'essai-'.uniqid(), 'titre' => 'Essai', 'categorie' => array_key_first(Article::CATEGORIES), 'publie' => false, 'publie_le' => now()->subMinute()]);
        foreach ($brouillons as $langue => $html) {
            $article->enregistrerBrouillon($langue, $html, '', []);
        }

        return $article;
    }

    public function test_les_notes_s_ajoutent_sans_effacer_les_precedentes(): void
    {
        $agent = $this->compte('general', ['name' => 'Awa']);
        $this->actingAs($agent);
        $demande = $this->demande();
        Livewire::test(ViewDemande::class, ['record' => $demande->id])
            ->callAction('note', ['note' => 'Première note'])->callAction('note', ['note' => 'Seconde note'])->assertSee('Première note')->assertSee('Seconde note');
        $this->assertSame(2, $demande->evenements()->where('visible_client', false)->where('user_id', $agent->id)->count());

        $candidature = Candidature::create(['prenom' => 'A', 'nom' => 'B', 'email' => 'a@exemple.bf', 'telephone' => '+226 70 12 34 56']);
        foreach (['Bon profil', 'Entretien fait'] as $note) {
            Livewire::test(ViewCandidature::class, ['record' => $candidature->id])
                ->callAction('suivre', ['statut' => $candidature->fresh()->statut->value, 'note' => $note])->assertHasNoActionErrors();
        }
        $this->assertMatchesRegularExpression('/^\d\d.* · Awa\nEntretien fait\n\n\d\d.* · Awa\nBon profil$/', str_replace("\r", '', $candidature->fresh()->note_interne));
    }

    public function test_prise_en_charge_et_attribution_en_lot(): void
    {
        $agent = $this->compte('reclamations');
        $collegue = $this->compte('reclamations');
        $parti = $this->compte('reclamations', ['actif' => false]);
        $this->assertSame([$agent->id, $collegue->id], collect(Demande::agents())->keys()->sort()->values()->all());
        $this->assertArrayNotHasKey($parti->id, Demande::agents());

        $this->actingAs($agent);
        [$libre, $autre, $finie] = [$this->demande(), $this->demande(['responsable_id' => $collegue->id]), $this->demande(['statut' => 'finalisee'])];
        Livewire::test(ListDemandes::class)->callTableBulkAction('prendre', [$libre, $autre, $finie]);
        $this->assertSame([$agent->id, StatutDemande::EnCours], [$libre->fresh()->responsable_id, $libre->fresh()->statut]);
        $this->assertSame(StatutDemande::EnCours, $libre->fresh()->statutPublic());
        $this->assertSame([$collegue->id, StatutDemande::Recue], [$autre->fresh()->responsable_id, $autre->fresh()->statut]);
        $this->assertNull($finie->fresh()->responsable_id);

        Livewire::test(ListDemandes::class)->callTableBulkAction('attribuer', [$libre, $autre], ['responsable_id' => $collegue->id]);
        $this->assertSame([$collegue->id, $collegue->id], [$libre->fresh()->responsable_id, $autre->fresh()->responsable_id]);

        $nouveau = $this->demande();
        Livewire::test(ViewDemande::class, ['record' => $nouveau->id])->callAction('prendre')->assertActionHidden('prendre');
        // Changer seulement le responsable dans « Faire avancer » : ni étape ni message au client
        $etapes = $nouveau->evenements()->count();
        Livewire::test(ViewDemande::class, ['record' => $nouveau->id])
            ->callAction('avancer', ['statut' => 'en_cours', 'visible_client' => true, 'responsable_id' => $collegue->id])->assertHasNoActionErrors();
        $this->assertSame([$collegue->id, $etapes], [$nouveau->fresh()->responsable_id, $nouveau->evenements()->count()]);
    }

    public function test_export_annonce_et_inscrit_au_journal(): void
    {
        $agent = $this->compte('reclamations');
        $this->actingAs($agent);
        $this->demande();
        Livewire::test(ListDemandes::class)->mountAction('exporter')->assertMountedActionModalSee('1 dossier(s)')->callMountedAction()->assertFileDownloaded();
        $trace = Activity::where('log_name', 'donnees-personnelles')->where('event', 'export')->sole();
        $this->assertSame($agent->id, $trace->causer_id);
        $this->assertStringNotContainsString('Essai', $trace->toJson());
    }

    public function test_suppressions_refusees_quand_un_element_en_depend(): void
    {
        $this->actingAs($this->compte('general'));
        $offre = OffreEmploi::create(['slug' => 'comptable', 'titre' => 'Comptable', 'publie_le' => now()]);
        $libre = OffreEmploi::create(['slug' => 'agent', 'titre' => 'Agent', 'publie_le' => now()]);
        Candidature::create(['prenom' => 'A', 'nom' => 'B', 'email' => 'a@exemple.bf', 'telephone' => '+226 70 12 34 56', 'offre_emploi_id' => $offre->id]);
        Livewire::test(ListOffresEmploi::class)->callTableBulkAction('delete', [$offre, $libre])->assertNotified();
        $this->assertSame(2, OffreEmploi::count());
        Livewire::test(ListOffresEmploi::class)->callTableBulkAction('delete', [$libre]);
        $this->assertSame([$offre->id], OffreEmploi::pluck('id')->all());

        $agence = Agence::create(['slug' => 'essai', 'nom' => 'Essai', 'ville' => 'Ouagadougou', 'quartier' => 'Zogona', 'lat' => 12.3, 'lng' => -1.5]);
        $demande = $this->demande(['agence_id' => $agence->id]);
        Livewire::test(EditAgence::class, ['record' => $agence->getRouteKey()])->callAction('delete');
        $this->assertModelExists($agence);
        $demande->delete();
        Livewire::test(EditAgence::class, ['record' => $agence->getRouteKey()])->callAction('delete');
        $this->assertModelMissing($agence);

        $image = ImageSite::create(['origine' => 'images/agences-1.webp']);
        $this->article(['fr' => '<p>x</p>'])->update(['image_id' => $image->id]);
        Livewire::test(ListImagesSite::class)->callTableBulkAction('delete', [$image]);
        $this->assertModelExists($image);
    }

    public function test_publication_en_lot_verifiee_et_dans_les_deux_langues(): void
    {
        $this->actingAs($this->compte('communication'));
        $bon = $this->article(['fr' => '<p>Bonjour</p>', 'en' => '<p>Hello</p>']);
        $mauvais = $this->article(['fr' => '<p>Bonjour</p>', 'en' => '<p><a href="#">x</a></p>']);
        Livewire::test(ListArticles::class)->callTableBulkAction('publier', [$bon, $mauvais])->assertNotified('1 élément publié');
        $bon->refresh();
        $this->assertTrue($bon->publie);
        $this->assertStringContainsString('Hello', $bon->getTranslation('contenu', 'en', false));
        $this->assertFalse($mauvais->fresh()->publie);
        $this->assertEmpty($mauvais->fresh()->getTranslation('contenu', 'fr', false));
    }

    public function test_historique_reprend_le_titre_et_l_image_sur_demande(): void
    {
        $this->actingAs($this->compte('communication'));
        [$a, $b] = [ImageSite::create(['origine' => 'images/a.webp']), ImageSite::create(['origine' => 'images/b.webp'])];
        $article = $this->article(['fr' => '<p>Un</p>']);
        $article->update(['image_id' => $a->id]);
        $article->publier('fr');
        $version = $article->versions()->latest('id')->first();
        $article->setTranslation('titre', 'fr', 'Nouveau')->fill(['image_id' => $b->id])->save();

        Livewire::test(EditeurArticle::class, ['record' => $article->getRouteKey()])->callAction('versions', ['version' => $version->id]);
        $this->assertSame(['Nouveau', $b->id], [$article->fresh()->titre, $article->fresh()->image_id]);
        Livewire::test(EditeurArticle::class, ['record' => $article->getRouteKey()])->callAction('versions', ['version' => $version->id, 'champs' => true]);
        $this->assertSame(['Essai', $a->id], [$article->fresh()->titre, $article->fresh()->image_id]);

        // Pas encore d'anglais en ligne : dit clairement, et langue gardée après une reprise
        $anglais = Livewire::withQueryParams(['langue' => 'en'])->test(EditeurArticle::class, ['record' => $article->getRouteKey()]);
        $this->assertSame('Pas encore en anglais', $anglais->instance()->barreEditeur()['etat']);
        $article->enregistrerBrouillon('en', '<p>One</p>', '', []);
        $article->publier('en');
        $anglais = Livewire::withQueryParams(['langue' => 'en'])->test(EditeurArticle::class, ['record' => $article->getRouteKey()]);
        $anglais->callAction('versions', ['version' => $article->versions()->where('langue', 'en')->value('id')]);
        $this->assertStringContainsString('langue=en', (string) $anglais->effects['redirect']);
    }

    public function test_restes_de_word_retires_par_le_serveur(): void
    {
        $html = NettoyageHtml::html('<p class="MsoNormal texte" style="mso-margin-top-alt:auto; color:red">Bonjour</p>');
        $this->assertStringNotContainsStringIgnoringCase('mso', $html);
        $this->assertStringContainsString('class="texte"', $html);
        $this->assertStringContainsString('color:red', $html);
    }
}
