<?php

namespace Tests\Feature;

use App\Enums\TypeDemande;
use App\Filament\Resources\Utilisateurs\Pages\CreateUtilisateur;
use App\Filament\Resources\Utilisateurs\Pages\EditUtilisateur;
use App\Filament\Resources\Utilisateurs\Pages\ListUtilisateurs;
use App\Models\Demande;
use App\Models\Candidature;
use App\Models\PageSite;
use App\Notifications\AdresseCompteModifiee;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Notifications\InvitationBackOffice;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Écran Administration › Utilisateurs : création avec invitation, rôles, désactivation, garde-fous contre l'élévation
 * de droits, suppression des seuls comptes jamais utilisés (repris du projet Acep-Burkina).
 */
class UtilisateursTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Notification::fake();
    }

    private function compte(string $role): User
    {
        return tap(User::factory()->create(['name' => 'Gestionnaire '.$role]))->assignRole($role);
    }

    private function idRole(string $nom): int
    {
        return Role::findByName($nom)->id;
    }

    public function test_l_ecran_est_reserve_a_l_equipe_technique_et_au_super_administrateur(): void
    {
        $this->actingAs($this->compte('technique'))->get('/admin/utilisateurs')->assertOk()->assertSee('Gestionnaire technique');
        $this->actingAs($this->compte('super_admin'))->get('/admin/utilisateurs')->assertOk();

        foreach (['general', 'communication', 'reclamations', 'rh'] as $role) {
            $this->actingAs($this->compte($role))->get('/admin/utilisateurs')->assertForbidden();
        }
    }

    public function test_creation_d_un_compte_avec_invitation(): void
    {
        $this->actingAs($this->compte('super_admin'));

        Livewire::test(CreateUtilisateur::class)
            ->fillForm(['name' => 'Mariam Zongo', 'email' => 'mariam.zongo@acep.test', 'roles' => [$this->idRole('rh')]])
            ->call('create')
            ->assertHasNoFormErrors();

        $compte = User::where('email', 'mariam.zongo@acep.test')->sole();
        $this->assertTrue($compte->hasRole('rh'));
        $this->assertTrue($compte->actif);
        $this->assertFalse(Hash::check('password', $compte->password));

        $lien = null;
        Notification::assertSentTo($compte, InvitationBackOffice::class, function (InvitationBackOffice $n) use ($compte, &$lien) {
            $lien = $n->url;

            return str_contains($n->url, '/admin/password-reset/reset') && str_contains($n->roles, 'Ressources humaines')
                && $n->toMail($compte)->actionText === 'Choisir mon mot de passe';
        });

        // Le lien reçu ouvre la page de choix du mot de passe
        auth()->logout();
        $this->get($lien)->assertOk();
    }

    public function test_un_role_et_une_adresse_unique_sont_exiges(): void
    {
        $this->actingAs($this->compte('technique'));

        Livewire::test(CreateUtilisateur::class)
            ->fillForm(['name' => 'Sans rôle', 'email' => 'sans-role@acep.test', 'roles' => []])
            ->call('create')
            ->assertHasFormErrors(['roles' => 'required']);

        $existant = $this->compte('rh');
        Livewire::test(CreateUtilisateur::class)
            ->fillForm(['name' => 'Doublon', 'email' => $existant->email, 'roles' => [$this->idRole('rh')]])
            ->call('create')
            ->assertHasFormErrors(['email' => 'unique']);
    }

    public function test_l_equipe_technique_ne_peut_pas_creer_de_super_administrateur(): void
    {
        $this->actingAs($this->compte('technique'));

        Livewire::test(CreateUtilisateur::class)
            ->fillForm(['name' => 'Élévation', 'email' => 'elevation@acep.test', 'roles' => [$this->idRole('super_admin')]])
            ->call('create')
            ->assertHasFormErrors(['roles']);

        $this->assertFalse(User::where('email', 'elevation@acep.test')->exists());
    }

    /** Audit du 19/12/2026 : l'équipe technique pouvait s'ouvrir les demandes, les CV et les données personnelles. */
    public function test_l_equipe_technique_n_attribue_pas_les_roles_a_donnees_personnelles(): void
    {
        $this->actingAs($this->compte('technique'));
        foreach (['general', 'reclamations', 'rh'] as $role) {
            Livewire::test(CreateUtilisateur::class)
                ->fillForm(['name' => 'Élévation', 'email' => $role.'@acep.test', 'roles' => [$this->idRole($role)]])
                ->call('create')->assertHasFormErrors(['roles']);
        }
        $this->assertFalse(User::where('name', 'Élévation')->exists());

        // Compte de la direction : adresse et rôles verrouillés, même envoyés de force ; nom et activation permis
        $direction = $this->compte('general');
        $adresse = $direction->email;
        Livewire::test(EditUtilisateur::class, ['record' => $direction->getRouteKey()])
            ->assertFormFieldIsDisabled('email')->assertFormFieldIsDisabled('roles')
            ->set('data.email', 'detourne@acep.test')->set('data.roles', [$this->idRole('technique')])
            ->fillForm(['name' => 'Direction', 'actif' => false])->call('save')->assertHasNoFormErrors();
        $direction->refresh();
        $this->assertSame([$adresse, 'Direction', false], [$direction->email, $direction->name, (bool) $direction->actif]);
        $this->assertTrue($direction->hasRole('general'));

        // Le super administrateur, lui, le peut : l'ancienne adresse est prévenue
        $this->actingAs($this->compte('super_admin'));
        Livewire::test(EditUtilisateur::class, ['record' => $direction->getRouteKey()])
            ->fillForm(['email' => 'nouvelle@acep.test', 'roles' => [$this->idRole('rh')]])->call('save')->assertHasNoFormErrors();
        $this->assertSame('nouvelle@acep.test', $direction->refresh()->email);
        $this->assertTrue($direction->hasRole('rh'));
        Notification::assertSentOnDemand(AdresseCompteModifiee::class, fn ($n, $canaux, $destinataire) => $destinataire->routes['mail'] === $adresse);
    }

    /** Audit du 19/12/2026 : fichiers privés, aperçus et enregistrements suivent les mêmes règles que le panneau. */
    public function test_un_compte_desactive_perd_aussi_les_fichiers_et_l_editeur(): void
    {
        Storage::fake('local');
        $candidature = Candidature::create(['prenom' => 'Awa', 'nom' => 'Essai', 'email' => 'awa@exemple.bf', 'telephone' => '70123456', 'consentement_le' => now()]);
        $cv = $candidature->addMedia(UploadedFile::fake()->createWithContent('cv.pdf', '%PDF-1.4 essai'))->toMediaCollection('cv');
        $page = PageSite::create(['slug' => 'page-essai', 'titre' => ['fr' => 'Essai']]);

        $rh = $this->compte('rh');
        $reponse = $this->actingAs($rh)->get("/admin/fichiers/{$cv->id}")->assertOk();
        $this->assertStringContainsString('no-store', $reponse->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', $reponse->headers->get('Cache-Control'));
        $this->actingAs($communication = $this->compte('communication'))->get("/admin/apercu/pages/{$page->id}/fr")->assertOk();

        // Double authentification exigée et pas encore activée : refusé aussi
        config(['site.double_auth_roles' => ['rh']]);
        $this->actingAs($rh)->get("/admin/fichiers/{$cv->id}")->assertForbidden();
        config(['site.double_auth_roles' => []]);

        foreach ([$rh, $communication] as $compte) {
            $compte->update(['actif' => false]);
        }
        $this->actingAs($rh->refresh())->get("/admin/fichiers/{$cv->id}")->assertForbidden();
        $this->actingAs($communication->refresh())->get("/admin/apercu/pages/{$page->id}/fr")->assertForbidden();
        $this->postJson("/admin/pages/{$page->id}/contenu", ['html' => '<p>x</p>', 'langue' => 'fr'])->assertForbidden();
    }

    public function test_la_desactivation_ferme_les_sessions(): void
    {
        config(['session.driver' => 'database']);
        $agent = $this->compte('rh');
        $autre = $this->compte('rh');
        foreach ([$agent, $autre] as $i => $compte) {
            DB::table('sessions')->insert(['id' => 's'.$i, 'user_id' => $compte->id, 'payload' => '', 'last_activity' => time()]);
        }
        $agent->update(['actif' => false]);

        $this->assertSame([$autre->id], DB::table('sessions')->pluck('user_id')->map(fn ($id) => (int) $id)->all());
        $this->assertNull($agent->refresh()->remember_token);
    }

    public function test_les_comptes_super_administrateur_sont_proteges(): void
    {
        $super = $this->compte('super_admin');
        $this->actingAs($this->compte('technique'));

        $this->get("/admin/utilisateurs/{$super->id}/edit")->assertForbidden();
    }

    public function test_ses_propres_roles_et_son_activation_sont_verrouilles(): void
    {
        $this->actingAs($moi = $this->compte('technique'));

        Livewire::test(EditUtilisateur::class, ['record' => $moi->getRouteKey()])
            ->assertFormFieldIsDisabled('roles')
            ->assertFormFieldIsDisabled('actif')
            ->fillForm(['name' => 'Nouveau nom'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Nouveau nom', $moi->refresh()->name);
        $this->assertTrue($moi->hasRole('technique'));
    }

    public function test_un_compte_desactive_n_ouvre_plus_le_back_office(): void
    {
        $agent = $this->compte('communication');
        $this->actingAs($agent)->get('/admin/produits')->assertOk();

        $this->actingAs($this->compte('technique'));
        Livewire::test(EditUtilisateur::class, ['record' => $agent->getRouteKey()])
            ->fillForm(['actif' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->actingAs($agent->refresh())->get('/admin/produits')->assertForbidden();
        $trace = Activity::inLog('comptes')->where('subject_id', $agent->id)->latest('id')->first();
        $this->assertFalse($trace->properties['attributes']['actif']);
    }

    public function test_les_changements_de_roles_sont_journalises_sans_le_mot_de_passe(): void
    {
        $agent = $this->compte('communication');
        $this->actingAs($auteur = $this->compte('super_admin'));

        Livewire::test(EditUtilisateur::class, ['record' => $agent->getRouteKey()])
            ->fillForm(['roles' => [$this->idRole('communication'), $this->idRole('rh')]])
            ->call('save')
            ->assertHasNoFormErrors();

        $trace = Activity::inLog('comptes')->where('event', 'roles')->sole();
        $this->assertSame($auteur->id, $trace->causer_id);
        $this->assertSame(['communication'], $trace->properties['old']['roles']);
        $this->assertSame(['communication', 'rh'], $trace->properties['attributes']['roles']);
        $this->assertStringNotContainsString('password', Activity::inLog('comptes')->get()->pluck('properties')->toJson());
    }

    public function test_renvoi_du_lien_de_mot_de_passe_depuis_la_liste(): void
    {
        $agent = $this->compte('rh');
        $this->actingAs($this->compte('technique'));

        Livewire::test(ListUtilisateurs::class)->callTableAction('inviter', $agent);

        Notification::assertSentTo($agent, InvitationBackOffice::class);
    }

    public function test_le_super_administrateur_supprime_un_compte_jamais_utilise(): void
    {
        $erreur = $this->compte('rh');
        DB::table('password_reset_tokens')->insert(['email' => $erreur->email, 'token' => 'x', 'created_at' => now()]);
        $this->actingAs($this->compte('super_admin'));

        Livewire::test(ListUtilisateurs::class)->callTableAction('delete', $erreur);

        $this->assertNull(User::find($erreur->id));
        $this->assertFalse(DB::table('password_reset_tokens')->where('email', $erreur->email)->exists());
        $this->assertFalse(DB::table('model_has_roles')->where('model_id', $erreur->id)->exists());
    }

    public function test_un_compte_qui_a_servi_ne_se_supprime_pas(): void
    {
        $connecte = $this->compte('rh');
        $connecte->forceFill(['derniere_connexion_le' => now()])->saveQuietly();

        $auteur = $this->compte('communication');
        activity()->causedBy($auteur)->log('Produit modifié');

        $responsable = $this->compte('reclamations');
        $demande = Demande::create(['type' => TypeDemande::Rappel, 'nom' => 'Client', 'telephone' => '70000000']);
        $demande->forceFill(['responsable_id' => $responsable->id])->saveQuietly();

        $neuf = $this->compte('rh');

        $this->actingAs($super = $this->compte('super_admin'));
        Livewire::test(ListUtilisateurs::class)
            ->assertTableActionHidden('delete', $connecte)
            ->assertTableActionHidden('delete', $auteur)
            ->assertTableActionHidden('delete', $responsable)
            ->assertTableActionHidden('delete', $super)
            ->assertTableActionVisible('delete', $neuf);

        $this->actingAs($this->compte('technique'));
        Livewire::test(ListUtilisateurs::class)->assertTableActionHidden('delete', $neuf);
    }

    public function test_la_derniere_connexion_est_notee(): void
    {
        $agent = $this->compte('rh');
        $this->assertNull($agent->derniere_connexion_le);

        event(new Login('web', $agent, false));

        $this->assertNotNull($agent->refresh()->derniere_connexion_le);
    }
}
