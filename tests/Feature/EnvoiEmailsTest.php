<?php

namespace Tests\Feature;

use App\Filament\Pages\ParametresDuSite;
use App\Models\User;
use App\Support\EnvoiEmails;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

/** Envoi réel des e-mails : avertissement tant que le .env n'est pas configuré, e-mail d'essai des Paramètres. */
class EnvoiEmailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->actingAs(tap(User::factory()->create(['email' => 'tech@acep.test']), fn (User $u) => $u->assignRole('technique')));
    }

    public function test_configuration_incomplete_signalee(): void
    {
        config(['mail.default' => 'log', 'mail.from.address' => 'hello@example.com']);
        $this->assertCount(2, EnvoiEmails::problemes());

        Livewire::test(ParametresDuSite::class)->assertSee('Envoi des e-mails pas encore configuré')->assertSee('MAIL_MAILER=log');
    }

    public function test_configuration_complete(): void
    {
        config(['mail.default' => 'smtp', 'mail.from.address' => 'noreply@acepburkina.com']);
        $this->assertTrue(EnvoiEmails::pret());

        Livewire::test(ParametresDuSite::class)->assertDontSee('Envoi des e-mails pas encore configuré');
    }

    public function test_email_d_essai(): void
    {
        config(['mail.default' => 'array', 'mail.from.address' => 'noreply@acepburkina.com']);
        Event::fake([MessageSent::class]);

        Livewire::test(ParametresDuSite::class)
            ->callAction('email_essai', ['adresse' => 'essai@acep.test'])
            ->assertHasNoActionErrors()
            ->assertNotified('E-mail écrit dans le journal du serveur, pas envoyé');

        Event::assertDispatched(MessageSent::class, fn (MessageSent $e) => array_key_exists('essai@acep.test', $e->message->getTo() ? collect($e->message->getTo())->mapWithKeys(fn ($a) => [$a->getAddress() => true])->all() : []));
    }

    public function test_erreur_du_serveur_d_envoi_affichee(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 2, 'mail.from.address' => 'noreply@acepburkina.com']);

        $this->assertNotNull(EnvoiEmails::essai('essai@acep.test'));
    }
}
