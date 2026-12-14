<?php

namespace App\Http\Middleware;

use App\Models\Redirection;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirections de la table « redirections » et de l'ancien domaine (§5.3), avant le routage.
 * Seules les requêtes GET et HEAD sont concernées ; le back office n'est jamais redirigé.
 */
class AppliquerRedirections
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $ancienDomaine = in_array(strtolower($request->getHost()), config('site.anciens_domaines'), true);
        $chemin = '/'.ltrim($request->path(), '/');

        if (! $ancienDomaine && preg_match('#^/(admin|livewire|filament|build|storage|up)(/|$)#', $chemin)) {
            return $next($request);
        }

        $regle = Redirection::pour($chemin);

        // Sur le nouveau domaine, une règle qui renvoie vers la page demandée tournerait en boucle
        if ($regle && ! $ancienDomaine && $regle->code !== 410
            && ! str_starts_with($regle->destination, 'http')
            && Redirection::normaliser((string) parse_url($regle->destination, PHP_URL_PATH)) === Redirection::normaliser($chemin)) {
            $regle = null;
        }

        if ($regle) {
            $regle->compterVisite();
            abort_if($regle->code === 410, 410);

            return redirect()->away($regle->urlDestination(), $regle->code);
        }

        // Ancien domaine, adresse hors inventaire : même chemin sur le nouveau domaine
        if ($ancienDomaine) {
            return redirect()->away(rtrim(config('app.url'), '/').$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
