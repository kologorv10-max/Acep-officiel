<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de sécurité sur toutes les réponses, et politique de sécurité du contenu (CSP) sur les pages du site
 * public : scripts du site et de ses seuls services tiers (Leaflet sur cdnjs, Cloudflare Turnstile), scripts en ligne
 * exécutables autorisés par nonce uniquement (les données passent par <script type="application/json">).
 * Le back office (/admin, /livewire) n'a pas de CSP : Filament (Alpine.js) a besoin d'« unsafe-eval ».
 * CSP_RAPPORT_SEUL=true : la politique est seulement signalée (console du navigateur), pas appliquée.
 * Un nouveau service tiers (script, image, cadre) doit être ajouté dans politique().
 */
class EnTetesSecurite
{
    public function handle(Request $request, Closure $next): Response
    {
        $backOffice = $request->is('admin', 'admin/*', 'livewire/*', 'livewire-*', 'filament/*');
        if (! $backOffice) {
            Vite::useCspNonce();
        }

        $reponse = $next($request);

        // Version de PHP : ne pas l'annoncer (celle d'Apache se masque dans sa configuration : ServerTokens Prod)
        header_remove('X-Powered-By');
        $reponse->headers->remove('X-Powered-By');

        $reponse->headers->set('X-Content-Type-Options', 'nosniff');
        $reponse->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $reponse->headers->set('X-Frame-Options', 'SAMEORIGIN');
        // Géolocalisation : « agence la plus proche » ; le reste est inutile au site
        $reponse->headers->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=(), payment=(), usb=()');
        // COOP n'est pris en compte qu'en HTTPS (en HTTP, le navigateur l'ignore et l'écrit en console)
        if ($request->isSecure()) {
            $reponse->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        }
        if ($request->isSecure() && app()->isProduction()) {
            $reponse->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $html = str_contains((string) $reponse->headers->get('Content-Type'), 'text/html');
        if (! $backOffice && $html) {
            $entete = config('site.csp_rapport_seul') ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
            $reponse->headers->set($entete, $this->politique(Vite::cspNonce()));
        }

        return $reponse;
    }

    /** Politique de contenu du site public. */
    public function politique(string $nonce): string
    {
        $vite = $this->serveurVite();

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => ["'self'", "'nonce-{$nonce}'", 'https://cdnjs.cloudflare.com', 'https://challenges.cloudflare.com', ...$vite],
            // Attributs style="" des pages, styles posés par Leaflet et <style> des couleurs : 'unsafe-inline' indispensable
            // (pas de nonce ici : un nonce désactiverait 'unsafe-inline')
            'style-src' => ["'self'", "'unsafe-inline'", 'https://cdnjs.cloudflare.com', ...$vite],
            'font-src' => ["'self'", 'data:'],
            // Tuiles des cartes (OpenStreetMap, Esri) et icônes de Leaflet
            'img-src' => ["'self'", 'data:', 'blob:', 'https://tile.openstreetmap.org', 'https://server.arcgisonline.com', 'https://cdnjs.cloudflare.com', ...$vite],
            'connect-src' => ["'self'", 'https://challenges.cloudflare.com', ...array_map(fn ($u) => str_replace('http', 'ws', $u), $vite), ...$vite],
            // Anti-robot Cloudflare ; bloc « Vidéo » de l'éditeur (YouTube sans cookies, Vimeo), chargé au clic seulement
            'frame-src' => ['https://challenges.cloudflare.com', 'https://www.youtube-nocookie.com', 'https://player.vimeo.com'],
            'frame-ancestors' => ["'self'"],
            'form-action' => ["'self'"],
            'base-uri' => ["'self'"],
            'object-src' => ["'none'"],
        ];

        $politique = collect($directives)->map(fn ($sources, $nom) => $nom.' '.implode(' ', array_unique($sources)))->implode('; ');

        return app()->isProduction() ? $politique.'; upgrade-insecure-requests' : $politique;
    }

    /** Serveur de développement de Vite (npm run dev), seulement en local. */
    private function serveurVite(): array
    {
        $fichier = public_path('hot');
        if (! app()->isLocal() || ! is_file($fichier)) {
            return [];
        }
        $origine = $this->origine(trim((string) file_get_contents($fichier)));

        return $origine ? [$origine] : [];
    }

    private function origine(string $url): string
    {
        $morceaux = parse_url($url);

        return isset($morceaux['scheme'], $morceaux['host'])
            ? $morceaux['scheme'].'://'.$morceaux['host'].(isset($morceaux['port']) ? ':'.$morceaux['port'] : '')
            : '';
    }
}
