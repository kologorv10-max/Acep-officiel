<?php

namespace Tests\Feature;

use App\Http\Middleware\EnTetesSecurite;
use Database\Seeders\ContenusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** En-têtes de sécurité et CSP à nonce du site public ; pas de CSP sur le back office ; aucun gestionnaire en ligne. */
class EnTetesSecuriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_public_en_tetes_et_csp_a_nonce(): void
    {
        $this->seed(ContenusSeeder::class);
        $reponse = $this->get('/')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Powered-By');

        $csp = $reponse->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([A-Za-z0-9]+)'/", $csp);
        $this->assertStringNotContainsString("'unsafe-eval'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        preg_match("/'nonce-([A-Za-z0-9]+)'/", $csp, $m);

        // Chaque <script> exécutable de la page porte le nonce (les blocs de données JSON n'en ont pas besoin)
        preg_match_all('/<script\b([^>]*)>/i', $reponse->getContent(), $scripts);
        foreach ($scripts[1] as $attributs) {
            if (str_contains($attributs, 'src="http') || preg_match('/type="application\/(ld\+)?json"/', $attributs)) {
                continue;
            }
            $this->assertStringContainsString('nonce="'.$m[1].'"', $attributs, "Script sans nonce : <script{$attributs}>");
        }
    }

    public function test_back_office_sans_csp(): void
    {
        $this->get('/admin/login')->assertOk()
            ->assertHeaderMissing('Content-Security-Policy')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_mode_signalement_seul_et_production(): void
    {
        config(['site.csp_rapport_seul' => true]);
        $this->get('/')->assertHeaderMissing('Content-Security-Policy')->assertHeader('Content-Security-Policy-Report-Only');

        $this->app->detectEnvironment(fn () => 'production');
        $this->assertStringEndsWith('upgrade-insecure-requests', (new EnTetesSecurite)->politique('abc'));
    }

    public function test_aucun_gestionnaire_d_evenement_en_ligne_dans_les_vues_du_site(): void
    {
        $fautifs = collect(File::allFiles(resource_path('views')))
            ->reject(fn ($f) => str_contains(str_replace('\\', '/', $f->getPathname()), '/views/filament/'))
            ->filter(fn ($f) => preg_match('/\son(click|change|input|submit|load|error|focus|blur|key\w+|mouse\w+)\s*=/i', File::get($f->getPathname())))
            ->map(fn ($f) => $f->getRelativePathname())->values()->all();

        $this->assertSame([], $fautifs, 'Gestionnaire en ligne (refusé par la CSP) : à remplacer par du JavaScript du site');
    }
}
