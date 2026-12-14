<?php

namespace Tests\Feature;

use App\Filament\Pages\SauvegardesSite;
use App\Models\User;
use App\Support\Sauvegardes;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Administration › Sauvegardes : réservé aux rôles des Paramètres, archives et dernier test affichés, archive chiffrée exigée
 * par la configuration, planification de nuit. Le test de restauration réel (mysqldump, MySQL) se lance à la main :
 * php artisan sauvegarde:tester.
 */
class SauvegardesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('sauvegardes');
        $this->seed(RoleSeeder::class);
    }

    private function compte(string $role): User
    {
        return tap(User::factory()->create(), fn (User $u) => $u->assignRole($role));
    }

    public function test_ecran_reserve_aux_roles_des_parametres(): void
    {
        foreach (['super_admin', 'general', 'technique'] as $role) {
            $this->actingAs($this->compte($role))->get(SauvegardesSite::getUrl(panel: 'admin'))->assertOk();
        }
        foreach (['communication', 'rh', 'reclamations'] as $role) {
            $this->actingAs($this->compte($role))->get(SauvegardesSite::getUrl(panel: 'admin'))->assertForbidden();
        }
    }

    public function test_archives_et_dernier_test_affiches(): void
    {
        $this->actingAs($this->compte('technique'));
        Livewire::test(SauvegardesSite::class)->assertSee('Aucune sauvegarde pour')->assertSee('encore été lancé');

        Storage::disk('sauvegardes')->put(config('backup.backup.name').'/2026-12-14-01-30-00.zip', str_repeat('x', 2048));
        Sauvegardes::enregistrerTest(true, 'archive ouverte, 37 tables');

        Livewire::test(SauvegardesSite::class)->assertSee('14/12/2026 01:30')->assertSee('Réussi')->assertSee('archive ouverte, 37 tables');
    }

    public function test_test_de_restauration_sans_sauvegarde_echoue_et_le_dit(): void
    {
        $this->artisan('sauvegarde:tester')->assertFailed();

        $test = Sauvegardes::dernierTest();
        $this->assertFalse($test['ok']);
        $this->assertStringContainsString('Aucune sauvegarde', $test['detail']);
    }

    public function test_configuration_et_planification(): void
    {
        $this->assertSame(['sauvegardes'], config('backup.backup.destination.disks'));
        $this->assertSame('default', config('backup.backup.encryption'));
        $this->assertContains(storage_path('app').DIRECTORY_SEPARATOR.'private', config('backup.backup.source.files.include'));

        $this->artisan('schedule:list')->expectsOutputToContain('backup:run')->expectsOutputToContain('sauvegarde:tester');
    }
}
