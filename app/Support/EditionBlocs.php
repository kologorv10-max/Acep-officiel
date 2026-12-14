<?php

namespace App\Support;

use App\Filament\Pages\TextesDuSite;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\Translator;

/**
 * Éléments des blocs de données modifiables dans l'éditeur visuel (10/12/2026, à la façon d'Elementor) : l'aperçu d'un
 * bloc est rendu en relevant les textes fixes qu'il affiche (chaînes __() des gabarits) ; l'éditeur les rend
 * modifiables sur place, enregistrés comme dans Apparence › Textes du site (pour tout le site). Les données (produits,
 * agences, FAQ…) se modifient dans leur écran.
 */
class EditionBlocs
{
    /** Aperçu d'un bloc suivi de ses textes modifiables : <script type="application/json" class="acep-sources">. */
    public static function apercuAvecSources(string $type, array $options): string
    {
        $original = app('translator');
        $enregistreur = new class($original->getLoader(), $original->getLocale()) extends Translator
        {
            public array $vus = [];

            public function get($key, array $replace = [], $locale = null, $fallback = true)
            {
                $resultat = parent::get($key, $replace, $locale, $fallback);
                if (is_string($key) && $replace === [] && is_string($resultat)) {
                    $this->vus[$key] = $resultat;
                }

                return $resultat;
            }
        };
        $enregistreur->setFallback($original->getFallback());
        app()->instance('translator', $enregistreur);
        Facade::clearResolvedInstance('translator');

        try {
            $html = BlocsDynamiques::rendre($type, $options);
        } finally {
            app()->instance('translator', $original);
            Facade::clearResolvedInstance('translator');
        }

        if (! TextesDuSite::canAccess()) {
            return $html;
        }
        $catalogue = TextesSite::zones();
        $sources = collect($enregistreur->vus)
            ->filter(fn (string $affiche, string $cle) => isset($catalogue[$cle]) && ! TextesSite::parametres($cle) && trim(strip_tags($affiche)) !== '')
            ->map(fn (string $affiche, string $cle) => ['cle' => $cle, 'texte' => html_entity_decode(strip_tags($affiche), ENT_QUOTES | ENT_HTML5)])
            ->values()->all();

        return $html.'<script type="application/json" class="acep-sources">'
            .json_encode($sources, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP).'</script>';
    }

    /** Modifie sur place un texte fixe du site (français, ou anglais en gardant le français). */
    public static function modifierTexte(string $cle, string $langue, string $valeur): void
    {
        abort_unless(TextesDuSite::canAccess(), 403);
        abort_unless(isset(TextesSite::zones()[$cle]) && ! TextesSite::parametres($cle), 422, 'Ce texte ne se modifie pas ici.');
        $valeur = trim(strip_tags($valeur));
        abort_if($valeur === '' || mb_strlen($valeur) > 500, 422, 'Le texte ne peut pas être vide (500 caractères au plus).');

        if ($langue === 'en') {
            TextesSite::modifier($cle, TextesSite::surcharges('fr')[$cle] ?? null, $valeur);
        } else {
            TextesSite::modifier($cle, $valeur);
        }
    }
}
