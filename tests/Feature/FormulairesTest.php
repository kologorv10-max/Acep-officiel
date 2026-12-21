<?php

namespace Tests\Feature;

use App\Enums\StatutDemande;
use App\Enums\TypeDemande;
use App\Filament\Resources\Candidatures\Pages\ListCandidatures;
use App\Filament\Resources\Demandes\Pages\ListDemandes;
use App\Filament\Resources\Demandes\Pages\ViewDemande;
use App\Models\Agence;
use App\Models\Candidature;
use App\Models\Demande;
use App\Models\OffreEmploi;
use App\Models\User;
use App\Notifications\AccuseReception;
use App\Notifications\AvancementDossier;
use App\Notifications\NouvelleSoumission;
use App\Rules\Turnstile;
use App\Settings\ParametresSite;
use Database\Seeders\ActualitesDocumentsOffresSeeder;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\ProduitSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Étape 5 : formulaires du site (« Être rappelé », crédit, compte, contact, signalement, candidature), numéro de
 * dossier, pièces jointes privées, e-mails, anti-robot, suivi public, registres du back office et durée de conservation.
 */
class FormulairesTest extends TestCase
{
    use RefreshDatabase;

    private string $agence;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
        $this->seed([RoleSeeder::class, ContenusSeeder::class, ProduitSeeder::class, ActualitesDocumentsOffresSeeder::class]);
        $this->agence = Agence::where('publie', true)->value('slug');
    }

    private function avecRole(string $role): User
    {
        return tap(User::factory()->create())->assignRole($role);
    }

    private function envoyer(string $route, array $donnees)
    {
        return $this->withHeader('Referer', url('/demande'))->postJson(route('formulaires.'.$route), $donnees);
    }

    private function credit(array $plus = []): array
    {
        return $plus + [
            'produit_souhaite' => 'Crédit TPE', 'montant' => 2500000, 'duree_mois' => 24, 'objet' => 'Achat de stock pour la rentrée',
            'activite' => 'Boutique Awa', 'secteur' => 'commerce', 'anciennete' => '3+', 'formalisation' => 'rccm', 'agence' => $this->agence,
            'prenom' => 'Awa', 'nom' => 'Ouédraogo', 'telephone' => '+226 70 12 34 56', 'email' => 'awa@exemple.bf',
            'eligibilite' => '1', 'consentement' => '1', '_formulaire' => 'dca',
        ];
    }

    public function test_les_formulaires_sont_branches_sur_le_serveur(): void
    {
        $demande = $this->get('/demande')->assertOk();
        foreach (['dca' => 'credit', 'doa' => 'compte'] as $id => $route) {
            $demande->assertSee('<form id="'.$id.'" method="post" action="'.route('formulaires.'.$route).'" enctype="multipart/form-data"', false);
        }
        $demande->assertSee('name="_token"', false)->assertSee('action="'.route('formulaires.suivi').'"', false)->assertSee('name="telephone" type="tel" inputmode="tel"', false);
        $this->get('/contact')->assertOk()
            ->assertSee('action="'.route('formulaires.contact').'"', false)->assertSee('action="'.route('formulaires.signalement').'"', false);
        $this->get('/recrutements')->assertOk()->assertSee('action="'.route('formulaires.candidature').'"', false);
        $this->get('/produits/credit-tpe')->assertOk()->assertSee('<form id="cb-drawer" method="post"', false);

        // Plus aucune note de démonstration ni promesse de SMS
        foreach (['/', '/demande', '/contact', '/recrutements', '/produits/credit-tpe'] as $page) {
            $this->get($page)->assertDontSee('numéro simulé')->assertDontSee('démonstration')->assertDontSee('reçu par SMS')
                ->assertDontSee('SMS de suivi')->assertDontSee('par e-mail ou SMS');
        }
    }

    public function test_demande_de_credit_numero_pieces_et_e_mails(): void
    {
        $reponse = $this->envoyer('credit', $this->credit(['cnib' => UploadedFile::fake()->create('cnib.pdf', 120, 'application/pdf')]))
            ->assertCreated()->assertJsonStructure(['numero', 'enregistre_le']);

        $this->assertMatchesRegularExpression('/^CRE-\d{4}-000001$/', $reponse->json('numero'));
        $demande = Demande::firstOrFail();
        $this->assertSame(TypeDemande::Credit, $demande->type);
        $this->assertSame(StatutDemande::Recue, $demande->statut);
        $this->assertSame([2500000, 24, 'Crédit TPE', '/demande'], [$demande->montant, $demande->duree_mois, $demande->produit, $demande->page_origine]);
        $this->assertSame('Plus de 3 ans', $demande->reponses()['Ancienneté de l’activité']);
        $this->assertNotNull($demande->consentement_le);
        $this->assertSame($this->agence, $demande->agence->slug);
        $this->assertCount(1, $demande->evenements);

        // Pièce jointe sur le disque privé
        $piece = $demande->getFirstMedia('pieces');
        $this->assertSame('local', $piece->disk);
        Storage::disk('local')->assertExists($piece->getPathRelativeToRoot());

        // Accusé de réception au déposant, alerte sans donnée personnelle au service des demandes
        Notification::assertSentTo($demande, AccuseReception::class);
        Notification::assertSentTo(new AnonymousNotifiable, NouvelleSoumission::class, function ($n, $canaux, $destinataire) use ($demande) {
            $texte = implode(' ', $n->lignes).$n->sujet;

            return $destinataire->routes['mail'] === app(ParametresSite::class)->email_demandes
                && str_contains($texte, $demande->numero) && ! str_contains($texte, 'Ouédraogo') && ! str_contains($texte, '70 12 34 56');
        });

        // Numéros suivants : séquentiels, par préfixe
        $this->envoyer('credit', $this->credit())->assertCreated()->assertJsonPath('numero', fn ($n) => str_ends_with($n, '-000002'));
        $this->envoyer('contact', ['nom' => 'Awa', 'telephone' => '70123456', 'message' => 'Quels sont vos horaires ?', 'consentement' => '1'])
            ->assertCreated()->assertJsonPath('numero', fn ($n) => str_starts_with($n, 'CT-') && str_ends_with($n, '-000001'));
    }

    public function test_chaque_formulaire_cree_son_dossier(): void
    {
        $this->envoyer('rappel', ['nom' => 'Awa', 'telephone' => '70123456', 'activite' => 'commerce', 'agence' => $this->agence])
            ->assertCreated()->assertJsonPath('numero', fn ($n) => str_starts_with($n, 'ACEP-'));
        $this->envoyer('compte', ['type_personne' => 'morale', 'produit_compte' => 'mbeog', 'agence' => $this->agence, 'prenom' => 'Awa', 'nom' => 'O.',
            'raison' => 'GIE Faso', 'telephone' => '70123456', 'ville' => 'Ouagadougou', 'consentement' => '1'])
            ->assertCreated()->assertJsonPath('numero', fn ($n) => str_starts_with($n, 'CPT-'));
        $this->envoyer('signalement', ['nom' => 'Awa', 'telephone' => '70123456', 'agence' => $this->agence, 'objet' => 'frais',
            'description' => 'Frais prélevés deux fois.', 'consentement' => '1', 'piece' => UploadedFile::fake()->image('recu.jpg')])
            ->assertCreated()->assertJsonPath('numero', fn ($n) => str_starts_with($n, 'REC-'));

        $this->assertSame(['rappel', 'compte', 'signalement'], Demande::orderBy('id')->pluck('type')->map->value->all());
        $rappel = Demande::where('type', 'rappel')->first();
        $this->assertNull($rappel->consentement_le);
        $this->assertSame('Commerce', $rappel->reponses()['Activité']);
        $this->assertSame('Épargne Éducation M’Beog Neere', Demande::where('type', 'compte')->value('produit'));
        $this->assertCount(1, Demande::where('type', 'signalement')->first()->getMedia('pieces'));
        // Sans e-mail : pas d'accusé de réception ; signalements : adresse des réclamations
        Notification::assertNotSentTo($rappel, AccuseReception::class);
        Notification::assertSentTo(new AnonymousNotifiable, NouvelleSoumission::class,
            fn ($n, $c, $d) => str_starts_with($n->sujet, 'Signalement') && $d->routes['mail'] === app(ParametresSite::class)->email_reclamations);
    }

    public function test_candidature_spontanee_ou_offre_ouverte_seulement(): void
    {
        $donnees = ['offre' => 'spontanee', 'prenom' => 'Awa', 'nom' => 'O.', 'email' => 'awa@exemple.bf', 'telephone' => '70123456',
            'consentement' => '1', 'cv' => UploadedFile::fake()->create('cv.pdf', 200, 'application/pdf')];
        $this->envoyer('candidature', $donnees)->assertCreated()->assertJsonPath('numero', fn ($n) => str_starts_with($n, 'CAND-'));
        $candidature = Candidature::firstOrFail();
        $this->assertSame('Candidature spontanée', $candidature->poste());
        $this->assertSame('local', $candidature->getFirstMedia('cv')->disk);
        Notification::assertSentTo($candidature, AccuseReception::class);

        // Offre clôturée refusée, offre ouverte acceptée
        $close = OffreEmploi::firstOrFail();
        $this->assertFalse($close->estOuverte());
        $this->envoyer('candidature', ['offre' => $close->slug] + $donnees)->assertUnprocessable()->assertJsonValidationErrors('offre');
        $close->update(['cloturee' => false, 'date_limite' => now()->addWeek()]);
        $this->envoyer('candidature', ['offre' => $close->slug, 'cv' => UploadedFile::fake()->create('cv.pdf', 200, 'application/pdf')] + $donnees)->assertCreated();
        $this->assertSame($close->id, Candidature::latest('id')->first()->offre_emploi_id);

        // CV obligatoire, formats contrôlés
        $this->envoyer('candidature', ['cv' => null] + $donnees)->assertJsonValidationErrors('cv');
        $this->envoyer('candidature', ['cv' => UploadedFile::fake()->create('cv.exe', 10, 'application/x-msdownload')] + $donnees)->assertJsonValidationErrors('cv');
    }

    public function test_validation_protections_et_limite(): void
    {
        // Champs obligatoires, consentement, agence inconnue, montant hors bornes, fichier trop lourd
        $this->envoyer('credit', $this->credit(['consentement' => null, 'agence' => 'inconnue', 'montant' => 50, 'eligibilite' => null,
            'rccm' => UploadedFile::fake()->create('rccm.pdf', 6000, 'application/pdf')]))
            ->assertUnprocessable()->assertJsonValidationErrors(['consentement', 'agence', 'montant', 'eligibilite', 'rccm'])
            ->assertJsonPath('errors.rccm.0', 'Fichier trop lourd : 5 Mo maximum.');
        // Champ piège rempli par un robot
        $this->envoyer('contact', ['nom' => 'Robot', 'telephone' => '70123456', 'message' => 'Achetez mes produits', 'consentement' => '1', 'site_web' => 'x'])
            ->assertJsonValidationErrors('site_web');
        $this->assertSame(0, Demande::count());

        // Cloudflare Turnstile actif : jeton obligatoire et vérifié auprès de Cloudflare
        config(['services.turnstile.site' => 'cle-site', 'services.turnstile.secret' => 'cle-secrete']);
        Http::fake([Turnstile::URL => Http::sequence()->push(['success' => false])->push(['success' => true])]);
        $contact = ['nom' => 'Awa', 'telephone' => '70123456', 'message' => 'Quels sont vos horaires ?', 'consentement' => '1'];
        $this->envoyer('contact', $contact)->assertJsonValidationErrors('cf-turnstile-response');
        $this->envoyer('contact', $contact + ['cf-turnstile-response' => 'jeton-refuse'])->assertJsonValidationErrors('cf-turnstile-response');
        $this->envoyer('contact', $contact + ['cf-turnstile-response' => 'jeton-valide'])->assertCreated();
        $this->get('/contact')->assertSee('class="cf-turnstile', false)->assertSee('challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', false);

        // 5 envois par minute et par formulaire
        config(['services.turnstile.site' => null, 'services.turnstile.secret' => null]);
        $this->travel(2)->minutes();
        foreach (range(1, 5) as $i) {
            $this->envoyer('contact', $contact)->assertCreated();
        }
        $this->envoyer('contact', $contact)->assertStatus(429)->assertJsonPath('message', fn ($m) => str_contains($m, 'réessayer'));
        $this->envoyer('rappel', ['nom' => 'Awa', 'telephone' => '70123456', 'activite' => 'commerce', 'agence' => $this->agence])->assertCreated();
    }

    public function test_sans_javascript_retour_a_la_page_avec_le_numero_ou_les_erreurs(): void
    {
        $this->from('/contact')->post(route('formulaires.contact'), ['nom' => 'Awa', 'telephone' => '70123456', 'message' => 'court', '_formulaire' => 'ct'])
            ->assertRedirect(url('/contact').'#ct');
        $this->get('/contact')->assertSee('Certains champs sont à corriger')->assertSee('Votre accord est nécessaire');

        $this->from('/contact')->post(route('formulaires.contact'), ['nom' => 'Awa', 'telephone' => '70123456', 'message' => 'Quels sont vos horaires ?',
            'consentement' => '1', '_formulaire' => 'ct'])->assertRedirect(url('/contact').'#ct');
        $numero = Demande::firstOrFail()->numero;
        $page = $this->get('/contact')->assertSee($numero);
        $this->assertStringContainsString('<form id="ct" method="post" action="'.route('formulaires.contact').'" enctype="multipart/form-data" hidden', $page->getContent());
    }

    public function test_suivi_public_par_numero_et_telephone(): void
    {
        $numero = $this->envoyer('credit', $this->credit())->json('numero');
        $demande = Demande::firstOrFail();

        $this->postJson(route('formulaires.suivi'), ['numero' => strtolower($numero), 'telephone' => '0022670123456'])->assertOk()
            ->assertJsonPath('trouve', true)->assertJsonPath('statut', 'Reçue')->assertJsonPath('etapes.0.etat', 'en_cours')
            ->assertJsonMissingPath('nom')->assertDontSee('Ouédraogo')->assertDontSee('awa@exemple.bf');
        $this->postJson(route('formulaires.suivi'), ['numero' => $numero, 'telephone' => '70000000'])->assertNotFound()->assertJsonPath('trouve', false);
        $this->postJson(route('formulaires.suivi'), ['numero' => 'XYZ-1', 'telephone' => '70123456'])->assertJsonValidationErrors('numero');

        // Étape visible : au suivi et par e-mail ; étape interne : ni l'un ni l'autre
        $agent = $this->avecRole('reclamations');
        $demande->avancer(StatutDemande::EnCours, 'Note réservée au service', false, $agent);
        Notification::assertNotSentTo($demande, AvancementDossier::class);
        // Audit du 19/12/2026 : un état gardé interne ne se voit pas au suivi, même par un message visible sans état
        $this->assertSame([StatutDemande::EnCours, StatutDemande::Recue], [$demande->statut, $demande->statutPublic()]);
        $this->postJson(route('formulaires.suivi'), ['numero' => $numero, 'telephone' => '70123456'])
            ->assertJsonPath('statut', 'Reçue')->assertJsonPath('etapes.0.etat', 'en_cours')->assertJsonPath('etapes.1.etat', 'a_venir');
        $demande->avancer(StatutDemande::Reponse, 'Accord de principe, rendez-vous en agence.', true, $agent);
        Notification::assertSentTo($demande, AvancementDossier::class);

        $suivi = $this->postJson(route('formulaires.suivi'), ['numero' => $numero, 'telephone' => '70 12 34 56'])->assertOk();
        $suivi->assertJsonPath('statut', 'Accord')->assertJsonPath('etapes.1.etat', 'fait')->assertJsonPath('etapes.2.etat', 'en_cours')
            ->assertJsonPath('messages.0.texte', 'Accord de principe, rendez-vous en agence.')->assertJsonCount(1, 'messages')
            ->assertDontSee('Note réservée');

        // État gardé interne puis annoncé sans changement
        $demande->avancer(StatutDemande::Finalisee, null, false, $agent);
        $this->assertSame(StatutDemande::Reponse, $demande->statutPublic());
        $demande->avancer(StatutDemande::Finalisee, null, true, $agent);
        $this->assertSame(StatutDemande::Finalisee, $demande->statutPublic());
    }

    public function test_registres_du_back_office_par_role(): void
    {
        $this->envoyer('credit', $this->credit(['cnib' => UploadedFile::fake()->create('cnib.pdf', 50, 'application/pdf')]));
        $this->envoyer('candidature', ['offre' => 'spontanee', 'prenom' => 'Awa', 'nom' => 'O.', 'email' => 'awa@exemple.bf', 'telephone' => '70123456',
            'consentement' => '1', 'cv' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf')]);
        $demande = Demande::firstOrFail();
        $piece = $demande->getFirstMedia('pieces');

        $reclamations = $this->avecRole('reclamations');
        $this->actingAs($reclamations)->get('/admin/demandes')->assertOk()->assertSee($demande->numero);
        $this->get('/admin/demandes/'.$demande->id)->assertOk()->assertSee('Boutique Awa')->assertSee('2 500 000 FCFA');
        $this->get(route('fichiers.prives', $piece))->assertOk();
        $this->get('/admin/candidatures')->assertForbidden();
        $this->get('/admin/demandes/create')->assertNotFound();

        Livewire::test(ViewDemande::class, ['record' => $demande->id])
            ->callAction('avancer', ['statut' => 'en_cours', 'commentaire' => 'Pris en charge', 'visible_client' => true])->assertHasNoActionErrors()
            ->callAction('attribuer', ['responsable_id' => $reclamations->id])
            ->callAction('note', ['note' => 'Rappeler mardi']);
        $demande->refresh();
        $this->assertSame([StatutDemande::EnCours, $reclamations->id], [$demande->statut, $demande->responsable_id]);
        $this->assertSame(['Pris en charge', 'Rappeler mardi'], $demande->evenements->pluck('commentaire')->filter()->values()->all());
        $note = $demande->evenements->last();
        $this->assertSame([false, $reclamations->id], [$note->visible_client, $note->user_id]);

        Livewire::test(ListDemandes::class)->assertCanSeeTableRecords([$demande])->callAction('exporter')->assertFileDownloaded();

        $rh = $this->avecRole('rh');
        $this->actingAs($rh)->get('/admin/candidatures')->assertOk()->assertSee(Candidature::first()->numero);
        $this->get('/admin/demandes')->assertForbidden();
        $this->get(route('fichiers.prives', $piece))->assertForbidden();
        Livewire::test(ListCandidatures::class)->callAction('exporter')->assertFileDownloaded();

        $this->actingAs($this->avecRole('communication'))->get('/admin/demandes')->assertForbidden();
        $this->post('/logout');
        auth()->logout();
        $this->get(route('fichiers.prives', $piece))->assertRedirect();
    }

    public function test_conservation_rgpd(): void
    {
        foreach (['rappel' => 23, 'compte' => 25, 'contact' => 11, 'credit' => 25, 'signalement' => 60] as $type => $mois) {
            $demande = Demande::create(['type' => $type, 'nom' => 'Essai', 'telephone' => '70123456']);
            $demande->timestamps = false;
            $demande->forceFill(['updated_at' => now()->subMonths($mois)])->save();
        }
        $vieille = Candidature::create(['prenom' => 'A', 'nom' => 'B', 'email' => 'a@b.bf', 'telephone' => '70123456']);
        $vieille->forceFill(['created_at' => now()->subMonths(25)])->save();
        Candidature::create(['prenom' => 'C', 'nom' => 'D', 'email' => 'c@d.bf', 'telephone' => '70123456']);

        $this->artisan('model:prune', ['--model' => [Demande::class, Candidature::class]])->assertSuccessful();

        // Compte et crédit de 25 mois supprimés ; rappel de 23 mois et contact de 11 mois gardés ; signalements jamais supprimés
        $this->assertSame(['rappel', 'contact', 'signalement'], Demande::orderBy('id')->pluck('type')->map->value->all());
        $this->assertSame(['C'], Candidature::pluck('prenom')->all());
    }

    /** Filtre « Poste visé » des candidatures (requête de la liste passée par le paramètre nommé $query). */
    public function test_le_filtre_poste_vise_des_candidatures_s_applique(): void
    {
        $offre = OffreEmploi::first();
        $spontanee = Candidature::create(['prenom' => 'A', 'nom' => 'B', 'email' => 'a@b.bf', 'telephone' => '70123456']);
        $surOffre = Candidature::create(['prenom' => 'C', 'nom' => 'D', 'email' => 'c@d.bf', 'telephone' => '70123456', 'offre_emploi_id' => $offre->id]);

        $this->actingAs($this->avecRole('super_admin'));
        Livewire::test(ListCandidatures::class)
            ->filterTable('offre', 'spontanee')->assertCountTableRecords(1)->assertCanSeeTableRecords([$spontanee])
            ->filterTable('offre', $offre->id)->assertCountTableRecords(1)->assertCanSeeTableRecords([$surOffre]);
    }
}
