<?php

namespace Tests\Feature;

use App\Filament\Pages\Supervision;
use App\Models\User;
use App\Settings\ParametresSite;
use App\Supervision\CertificatCheck;
use App\Supervision\ConfigurationProductionCheck;
use App\Supervision\StockageCheck;
use App\Support\Alertes;
use App\Support\DestinataireSupervision;
use App\Support\MatriceDroits;
use App\Support\Surveillance;
use Illuminate\Support\Facades\Notification;
use Spatie\Health\Checks\Checks\UsedDiskSpaceCheck;
use Spatie\Health\Notifications\CheckFailedNotification;
use Carbon\CarbonInterface;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Health\Facades\Health;
use Spatie\Health\Models\HealthCheckResultHistoryItem;
use Tests\TestCase;

/** Administration › Surveillance et /sante (EX 4.13.1, repris d'Acep-Burkina). */
class SurveillanceTest extends TestCase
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

    /** Un lot de résultats de contrôles, comme ceux qu'enregistre health:check. */
    private function resultats(array $statuts, ?CarbonInterface $le = null): void
    {
        $lot = (string) Str::uuid();
        foreach ($statuts as $nom => $statut) {
            $ligne = HealthCheckResultHistoryItem::create([
                'check_name' => $nom, 'check_label' => $nom, 'status' => $statut,
                'notification_message' => '', 'short_summary' => $statut, 'meta' => [], 'batch' => $lot, 'ended_at' => now(),
            ]);
            if ($le) {
                $ligne->forceFill(['created_at' => $le])->save();
            }
        }
    }

    public function test_sante_repond_ok_ou_503_sans_detail(): void
    {
        $this->resultats(['Database' => 'ok', 'UsedDiskSpace' => 'warning']);
        $this->get('/sante')->assertOk()->assertJson(['statut' => 'ok'])->assertHeader('Cache-Control', 'no-store, private');

        $this->resultats(['Database' => 'ok', 'UsedDiskSpace' => 'failed']);
        $this->get('/sante')->assertStatus(503)->assertJson(['statut' => 'degrade'])->assertDontSee('UsedDiskSpace');
    }

    public function test_sante_en_503_en_production_si_les_controles_ne_tournent_plus(): void
    {
        $this->resultats(['Database' => 'ok'], now()->subMinutes(30));
        $this->get('/sante')->assertOk();

        app()->detectEnvironment(fn () => 'production');
        $this->get('/sante')->assertStatus(503);
    }

    public function test_les_controles_sont_enregistres_et_affiches(): void
    {
        Health::clearChecks()->checks([StockageCheck::new()]);
        $this->artisan('health:check', ['--no-notification' => true])->assertSuccessful();

        $this->assertSame('ok', HealthCheckResultHistoryItem::where('check_label', 'Stockage des fichiers')->value('status'));
        $this->actingAs($this->compte('technique'))->get(Supervision::getUrl())->assertOk()
            ->assertSee('Stockage des fichiers')->assertSee('Derniers contrôles');
    }

    public function test_controles_declares(): void
    {
        $libelles = collect(Health::registeredChecks())->map->getLabel()->all();

        foreach (['Base de données', 'Cache', 'Stockage des fichiers', 'Espace disque', 'Tâches planifiées (cron)', 'Sauvegardes'] as $libelle) {
            $this->assertContains($libelle, $libelles);
        }
    }

    public function test_ecran_reserve_aux_roles_des_parametres(): void
    {
        foreach (['super_admin' => 200, 'general' => 200, 'technique' => 200, 'communication' => 403, 'reclamations' => 403, 'rh' => 403] as $role => $statut) {
            $this->actingAs($this->compte($role))->get(Supervision::getUrl())->assertStatus($statut);
        }
        $ligne = collect(MatriceDroits::lignes())->firstWhere('ecran', 'Surveillance');
        $this->assertSame('Administration', $ligne['groupe']);
        $this->assertNull($ligne['droits']['communication']);
    }

    public function test_alertes_a_l_adresse_de_l_equipe_technique(): void
    {
        $parametres = app(ParametresSite::class);
        $parametres->email_technique = 'exploitation@acep.bf';
        $parametres->save();

        $this->assertSame('exploitation@acep.bf', (new DestinataireSupervision)->routeNotificationForMail());
    }

    public function test_un_incident_arrive_dans_la_cloche_de_l_equipe_technique(): void
    {
        $technique = $this->compte('technique');
        $communication = $this->compte('communication');

        Alertes::incident('Incident détecté par la surveillance du site', 'Espace disque', Supervision::getUrl(panel: 'admin'));

        $this->assertSame(1, $technique->notifications()->count());
        $this->assertSame(0, $communication->notifications()->count());
    }

    public function test_probleme_signale_au_tableau_de_bord(): void
    {
        $this->resultats(['Espace disque' => 'failed', 'Cache' => 'ok']);

        $this->actingAs($this->compte('technique'))->get('/admin')->assertOk()
            ->assertSee('Surveillance du site')->assertSee('Espace disque en échec');
        \Illuminate\Support\Once::flush();
        $this->actingAs($this->compte('communication'))->get('/admin')->assertOk()->assertDontSee('Espace disque en échec');
        \Illuminate\Support\Once::flush();

        $this->resultats(['Espace disque' => 'warning', 'Cache' => 'ok']);
        $this->actingAs($this->compte('technique'))->get('/admin')->assertOk()->assertDontSee('Surveillance du site :', false);
    }

    public function test_messages_de_la_bibliotheque_traduits(): void
    {
        $this->assertSame('Le disque du serveur est presque plein (88 % utilisés) : faire de la place ou l’agrandir.', Surveillance::francais('The disk is almost full (88% used).'));
        $this->assertStringStartsWith('Les tâches planifiées n’ont pas tourné depuis plus de 5 minutes', Surveillance::francais('The last run of the schedule was more than 5 minutes ago.'));
        $this->assertSame('Production seulement', Surveillance::francais('Skipped'));
        $this->assertSame('Message inconnu', Surveillance::francais('Message inconnu'));
    }

    public function test_e_mail_d_alerte_en_francais(): void
    {
        Notification::fake();
        Health::clearChecks()->checks([UsedDiskSpaceCheck::new()->label('Espace disque')->failWhenUsedSpaceIsAbovePercentage(0)]);

        $this->artisan('health:check')->assertSuccessful();

        Notification::assertSentTo(new DestinataireSupervision, CheckFailedNotification::class, function (CheckFailedNotification $n) {
            $mail = $n->toMail();
            $html = (string) $mail->render();
            $this->assertStringContainsString('problème détecté', $mail->subject);
            $this->assertStringContainsString('Le disque du serveur est presque plein', $html);
            $this->assertStringNotContainsString('almost full', $html);

            return true;
        });
    }

    public function test_configuration_de_production_incomplete_et_site_sans_https(): void
    {
        config(['mail.default' => 'log', 'services.turnstile.site' => null, 'app.url' => 'http://acep.bf', 'app.debug' => false]);

        $resultat = ConfigurationProductionCheck::new()->run();
        $this->assertSame('failed', $resultat->status->value);
        $message = $resultat->getNotificationMessage();
        foreach (['Turnstile', 'MAIL_MAILER', 'https'] as $attendu) {
            $this->assertStringContainsString($attendu, $message);
        }
        $this->assertSame('failed', CertificatCheck::new()->run()->status->value);
    }
}
