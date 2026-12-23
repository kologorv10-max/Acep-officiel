<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\Demande;
use App\Notifications\AccuseReception;
use App\Support\ImagesAdaptees;
use Database\Seeders\ContenusSeeder;
use Database\Seeders\ProduitSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Audit du 19/12/2026, lots 4 et 5 : images à la taille de l'écran, scripts à la demande, suite d'une demande envoyée. */
class SimulateursEtPerformanceAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, ContenusSeeder::class, ProduitSeeder::class]);
    }

    private function compte(string $personne, bool $json = true)
    {
        Notification::fake();
        $donnees = ['type_personne' => $personne, 'produit_compte' => 'epargne-libre', 'ville' => 'Ouagadougou', 'agence' => Agence::where('publie', true)->value('slug'), 'prenom' => 'Awa', 'nom' => 'Essai',
            'raison' => 'Essai SARL', 'telephone' => '+226 00 00 00 00', 'email' => 'test-audit@exemple.com', 'consentement' => '1', '_formulaire' => 'doa'];
        $this->withHeader('Referer', url('/demande'));

        return $json ? $this->postJson(route('formulaires.compte'), $donnees) : $this->post(route('formulaires.compte'), $donnees);
    }

    public function test_images_dimensions_versions_reduites_et_chargement_differe(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match_all('/<img\b[^>]*>/', $html, $images);
        $adaptees = array_filter($images[0], fn ($i) => str_contains($i, ' srcset='));
        $this->assertGreaterThan(10, count($adaptees));
        foreach ($adaptees as $image) {
            $this->assertMatchesRegularExpression('/ width="\d+".* height="\d+"/', $image);
            $this->assertStringContainsString(' sizes="', $image);
            preg_match_all('#(/images/vignettes/[^ "]+) \d+w#', $image, $versions);
            foreach ($versions[1] as $version) {
                $this->assertFileExists(public_path(urldecode(strtok($version, '?'))));
                $this->assertMatchesRegularExpression('/\?v=[0-9a-f]{8}$/', $version);
            }
        }
        $this->assertSame('<p>sans image</p>', ImagesAdaptees::appliquer('<p>sans image</p>'));
    }

    /** Toute image ajoutée à public/images a ses versions réduites : sinon lancer « php artisan images:vignettes ». */
    public function test_l_index_des_vignettes_est_a_jour(): void
    {
        foreach (ImagesAdaptees::index() as $chemin => [$largeur, $hauteur, $versions, $empreinte]) {
            $this->assertFileExists(public_path($chemin));
            // Photo remplacée sous le même nom : l'empreinte (?v=…) doit changer, sinon les navigateurs gardent l'ancienne
            $this->assertSame(substr(md5_file(public_path($chemin)), 0, 8), $empreinte, $chemin);
            $this->assertSame([$largeur, $hauteur], array_slice(getimagesize(public_path($chemin)), 0, 2), $chemin);
            foreach ($versions as $version) {
                $this->assertFileExists(public_path(ImagesAdaptees::vignette($chemin, $version)));
            }
        }
        foreach (glob(public_path('images/{*,maquette/*,pictos/*}.{jpg,png,webp}'), GLOB_BRACE) as $fichier) {
            $chemin = 'images/'.str_replace('\\', '/', substr($fichier, strlen(public_path('images/'))));
            $this->assertArrayHasKey($chemin, ImagesAdaptees::index());
        }
    }

    public function test_leaflet_et_turnstile_charges_a_la_demande(): void
    {
        config(['services.turnstile.site_key' => 'cle']);
        $this->get('/agences')->assertDontSee('<script src="https://cdnjs', false)->assertDontSee('<script src="https://challenges', false)->assertSee('data-leaflet', false);
    }

    public function test_apres_l_envoi_pieces_et_agence_a_l_ecran_et_dans_l_e_mail(): void
    {
        $suite = $this->compte('physique')->assertCreated()->json('suite');
        $this->assertStringContainsString('Photocopie simple de la CNIB ou du passeport', $suite);
        $this->assertStringContainsString('Itinéraire', $suite);
        Notification::assertSentTo(Demande::sole(), AccuseReception::class, function (AccuseReception $n) {
            $texte = implode(' ', $n->toMail(Demande::sole())->introLines);

            return str_contains($texte, 'Pièces à présenter en agence : ') && str_contains($texte, 'du lundi au vendredi');
        });

        $this->assertStringContainsString('Extrait RCCM et numéro IFU', $this->compte('morale')->assertCreated()->json('suite'));

        // Sans JavaScript : même contenu dans la page
        $this->compte('physique', false)->assertRedirect();
        $this->get('/demande')->assertSee('Pièces à présenter en agence');
    }

    /** Sans JavaScript : la saisie revient, chaque champ en erreur est nommé et marqué (n° 29). */
    public function test_formulaire_refuse_sans_javascript_saisie_rendue(): void
    {
        $this->withHeader('Referer', url('/demande'))->post(route('formulaires.credit'), [
            'produit_souhaite' => 'Crédit PME', 'montant' => 5000, 'duree_mois' => 24, 'objet' => 'Stock <b>"test"</b> & rentrée', 'activite' => 'Boutique "Awa"',
            'prenom' => 'Awa', 'nom' => 'Essai 2', 'telephone' => '123', 'eligibilite' => '1', '_formulaire' => 'dca',
        ])->assertRedirect(url('/demande').'#dca');
        $html = $this->get('/demande')->assertOk()->getContent();
        preg_match('~<form id="dca".*?</form>~s', $html, $f);
        $this->assertStringContainsString('<option selected value="Crédit PME">', $f[0]);
        $this->assertSame(1, substr_count(str($f[0])->between('name="duree_mois"', '</select>'), ' selected'));
        $this->assertStringContainsString('<option selected value="24">', $f[0]);
        $this->assertStringContainsString('value="Boutique &quot;Awa&quot;"', $f[0]);
        $this->assertStringContainsString('&lt;b&gt;&quot;test&quot;&lt;/b&gt; &amp; rentrée</textarea>', $f[0]);
        $this->assertStringContainsString('<p class="err-msg" id="dca-telephone-err">Numéro invalide', $f[0]);
        $this->assertMatchesRegularExpression('~name="eligibilite"[^>]* checked~', $f[0]);
        $this->assertStringContainsString('Téléphone (WhatsApp si possible) : Numéro invalide', $f[0]);
        $this->assertStringContainsString('Nom : Un nom ne contient pas de chiffre.', $f[0]);
        // L'autre formulaire de la page n'est pas touché
        preg_match('~<form id="doa".*?</form>~s', $html, $autre);
        $this->assertStringNotContainsString('aria-invalid', $autre[0]);
    }

    public function test_session_expiree_nouveau_jeton_et_retour_au_formulaire(): void
    {
        $this->getJson('/formulaires/jeton')->assertOk()->assertJsonStructure(['jeton']);
        $this->get('/sitemap.xml')->assertDontSee('formulaires/jeton');

        Route::middleware('web')->post('/formulaires/essai-expire', fn () => abort(419));
        $this->withHeader('Referer', url('/contact'))->post('/formulaires/essai-expire', ['_formulaire' => 'ct', 'nom' => 'Awa', 'message' => 'Bonjour à vous'])
            ->assertRedirect(url('/contact').'#ct');
        $this->get('/contact')->assertSee('restée ouverte trop longtemps')->assertSee('value="Awa"', false)->assertSee('Bonjour à vous</textarea>', false);
    }

    /** Une adresse IP est partagée par de nombreux clients d'un opérateur mobile : la limite serrée porte sur le téléphone (n° 28). */
    public function test_clients_differents_derriere_la_meme_adresse(): void
    {
        Notification::fake();
        foreach (range(1, 8) as $n) {
            $this->withHeader('Referer', url('/contact'))->postJson(route('formulaires.contact'), ['nom' => 'Essai', 'telephone' => '7000000'.$n, 'message' => 'Bonjour à toute l’équipe', 'consentement' => '1'])->assertCreated();
        }
    }
}
