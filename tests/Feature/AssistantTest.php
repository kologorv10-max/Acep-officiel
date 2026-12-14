<?php

namespace Tests\Feature;

use App\Filament\Resources\QuestionsAssistant\Pages\ListQuestionsAssistant;
use App\Filament\Widgets\ASurveiller;
use App\Models\QuestionAssistant;
use App\Models\QuestionFaq;
use App\Models\User;
use App\Support\Assistant;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Once;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Assistant du site branché sur la FAQ (14/12/2026) : réponse choisie par le serveur parmi les questions publiées,
 * question enregistrée sans donnée personnelle, avis du visiteur, écran Relation client › Questions de l'assistant
 * (« Ajouter à la FAQ »), ligne du tableau de bord, conservation 12 mois.
 */
class AssistantTest extends TestCase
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

    private function poser(string $question, string $prefixe = ''): array
    {
        return $this->postJson($prefixe.'/assistant/question', ['question' => $question, 'page' => 'https://acep.bf/credit?x=1'])
            ->assertOk()->json();
    }

    public function test_reponse_tiree_de_la_faq_et_question_enregistree(): void
    {
        $r = $this->poser('Je veux un prêt pour mon commerce, quelles conditions ?');
        $this->assertTrue($r['trouve']);
        $this->assertSame('Quelles sont les conditions pour obtenir un crédit ?', $r['question']);
        $this->assertStringContainsString('activité commerciale', $r['reponse']);
        $this->assertNotEmpty($r['proches']);

        $q = QuestionAssistant::firstOrFail();
        $this->assertSame($r['jeton'], $q->jeton);
        $this->assertSame('/credit', $q->page);
        $this->assertSame('fr', $q->langue);
        $this->assertSame(QuestionFaq::where('question->fr', $r['question'])->value('id'), $q->faq_question_id);
    }

    public function test_synonymes_et_sujets_proposes(): void
    {
        foreach (['Conditions du crédit', 'Ouvrir un compte', 'Taux d’épargne', 'Horaires', 'Réclamation', 'Où est votre agence à Bobo ?', 'tontine'] as $question) {
            $this->assertTrue($this->poser($question)['trouve'], $question);
        }
        $this->assertStringContainsString('horaires', mb_strtolower($this->poser('À quelle heure ouvrez-vous le samedi ?')['question']));
    }

    public function test_jetons_remplaces_dans_la_reponse(): void
    {
        $r = $this->poser('horaires d’ouverture des agences');
        $this->assertStringNotContainsString('{horaires_phrase}', $r['reponse']);
        $this->assertStringNotContainsString('{agences}', $r['reponse']);
    }

    public function test_sans_reponse_et_question_non_publiee_ignoree(): void
    {
        $r = $this->poser('Vendez-vous des pizzas ?');
        $this->assertFalse($r['trouve']);
        $this->assertNull(QuestionAssistant::first()->faq_question_id);

        QuestionFaq::query()->update(['publie' => false]);
        $this->assertFalse($this->poser('Conditions du crédit')['trouve']);
    }

    public function test_aucune_donnee_personnelle_enregistree(): void
    {
        $this->poser('Rappelez moi au 70 12 34 56 ou +226 66 12 79 79, jean.dupont@exemple.bf merci');
        $texte = QuestionAssistant::first()->question;
        $this->assertStringNotContainsString('70 12', $texte);
        $this->assertStringNotContainsString('79 79', $texte);
        $this->assertStringNotContainsString('jean.dupont', $texte);
        $this->assertStringContainsString('[numéro retiré]', $texte);
        $this->assertStringContainsString('[e-mail retiré]', $texte);
        $this->assertSame(['id', 'jeton', 'question', 'langue', 'faq_question_id', 'score', 'page', 'utile', 'traitee', 'created_at', 'updated_at'],
            array_keys(QuestionAssistant::first()->getAttributes()), 'Ni adresse IP ni identité');
        $this->assertLessThanOrEqual(Assistant::LONGUEUR_MAX + 1, mb_strlen(Assistant::anonymiser(str_repeat('crédit ', 200))));
    }

    public function test_avis_du_visiteur(): void
    {
        $r = $this->poser('Conditions du crédit');
        $this->postJson('/assistant/avis', ['jeton' => $r['jeton'], 'utile' => false])->assertOk()->assertJson(['ok' => true]);
        $this->assertFalse(QuestionAssistant::first()->utile);
        $this->postJson('/assistant/avis', ['jeton' => 'pas-un-jeton', 'utile' => true])->assertStatus(422);

        // Plus d'une heure après : l'avis n'est plus accepté
        $this->travel(2)->hours();
        $this->postJson('/assistant/avis', ['jeton' => $r['jeton'], 'utile' => true])->assertJson(['ok' => false]);
        $this->assertFalse(QuestionAssistant::first()->utile);
    }

    public function test_en_anglais_et_limite(): void
    {
        $r = $this->poser('opening hours', '/en');
        $this->assertTrue($r['trouve']);
        $this->assertSame('en', QuestionAssistant::first()->langue);

        $this->postJson('/assistant/question', ['question' => ''])->assertStatus(422);
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/assistant/question', ['question' => 'horaires']);
        }
        $this->postJson('/assistant/question', ['question' => 'horaires'])->assertStatus(429);
    }

    public function test_assistant_branche_dans_les_pages(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<form id="chatForm"[^>]*><input type="hidden" name="_token"#', $html);
        $this->assertStringContainsString('"assistant":'.json_encode(url('/assistant/question'), JSON_UNESCAPED_SLASHES), $html);
    }

    public function test_ecran_ajouter_a_la_faq_et_traiter(): void
    {
        $this->poser('Vendez-vous des pizzas ?');
        $this->poser('Conditions du crédit');
        $sans = QuestionAssistant::whereNull('faq_question_id')->first();
        $avec = QuestionAssistant::whereNotNull('faq_question_id')->first();

        $this->actingAs($this->compte('communication'));
        Livewire::test(ListQuestionsAssistant::class)->assertOk()
            ->assertCanSeeTableRecords([$sans])->assertCanNotSeeTableRecords([$avec])
            ->callTableAction('ajouterFaq', $sans, ['question' => 'Vendez-vous des pizzas ?', 'reponse' => 'Non, ACEP Burkina propose du crédit et de l’épargne.', 'theme' => 'acep', 'icone' => 'info', 'publie' => true])
            ->assertHasNoTableActionErrors();
        $this->assertTrue($sans->refresh()->traitee);
        $this->assertTrue(QuestionFaq::where('question->fr', 'Vendez-vous des pizzas ?')->where('publie', true)->exists());

        // L'assistant la propose aussitôt
        $this->assertSame('Vendez-vous des pizzas ?', $this->poser('pizzas')['question']);
    }

    public function test_droits_et_tableau_de_bord(): void
    {
        $this->poser('Vendez-vous des pizzas ?');
        foreach (['general' => 200, 'communication' => 200, 'reclamations' => 200, 'rh' => 403, 'technique' => 403] as $role => $code) {
            $this->actingAs($this->compte($role))->get('/admin/questions-assistant')->assertStatus($code);
        }

        // Relation client : liste sans le bouton « Ajouter à la FAQ » (pas de droit sur la FAQ)
        $this->actingAs($this->compte('reclamations'));
        Livewire::test(ListQuestionsAssistant::class)->assertTableActionHidden('ajouterFaq', QuestionAssistant::first())
            ->assertTableActionVisible('traiter', QuestionAssistant::first());

        Once::flush();
        $this->actingAs($this->compte('communication'));
        $this->assertTrue(ASurveiller::canView());
        $this->get('/admin')->assertOk()->assertSee('posée à l’assistant sans réponse satisfaisante', false);
    }

    public function test_conservation_12_mois(): void
    {
        $this->poser('Conditions du crédit');
        $this->travel(13)->months();
        $this->poser('Horaires');
        Artisan::call('model:prune', ['--model' => [QuestionAssistant::class]]);
        $this->assertSame(1, QuestionAssistant::count());
    }

    public function test_politique_de_confidentialite(): void
    {
        $this->get('/confidentialite')->assertOk()->assertSee('Questions posées à l’assistant du site', false)->assertSee('12 mois');
    }
}
