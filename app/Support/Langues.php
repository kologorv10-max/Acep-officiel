<?php

namespace App\Support;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;

/**
 * Langues du site public (étape 6c) : français à la racine, anglais sous /en. Le back office, les adresses techniques
 * (admin, livewire, fichiers, images…) et les e-mails restent en français.
 */
class Langues
{
    public const LANGUES = ['fr' => 'Français', 'en' => 'English'];

    public const PAR_DEFAUT = 'fr';

    /** Premiers segments d'adresse jamais préfixés par /en (back office, fichiers statiques). */
    public const HORS_LANGUE = ['admin', 'livewire', 'filament', 'storage', 'build', 'images', 'fonts', 'marque', 'up', 'vendor', 'css', 'js', 'favicon.ico', 'robots.txt', 'sitemap.xml'];

    public static function courante(): string
    {
        return array_key_exists(App::getLocale(), self::LANGUES) ? App::getLocale() : self::PAR_DEFAUT;
    }

    public static function estAnglais(): bool
    {
        return self::courante() === 'en';
    }

    /** Fixe la langue (traductions, dates de Carbon) et rend la précédente. */
    public static function activer(string $langue): string
    {
        $avant = App::getLocale();
        App::setLocale(array_key_exists($langue, self::LANGUES) ? $langue : self::PAR_DEFAUT);

        return $avant;
    }

    /** Exécute $action dans la langue donnée (adresses en /en comprises), puis rétablit la langue courante. */
    public static function dans(string $langue, callable $action): mixed
    {
        $avant = self::activer($langue);
        try {
            return $action();
        } finally {
            App::setLocale($avant);
        }
    }

    /** URL::formatPathUsing : en anglais, /x devient /en/x (sauf adresses hors langue et adresses déjà préfixées). */
    public static function formaterChemin(string $chemin): string
    {
        if (! self::estAnglais()) {
            return $chemin;
        }
        $premier = Str::before(ltrim($chemin, '/'), '/');
        if ($premier === 'en' || in_array($premier, self::HORS_LANGUE, true)) {
            return $chemin;
        }

        return '/en'.($chemin === '/' || $chemin === '' ? '' : '/'.ltrim($chemin, '/'));
    }

    /** Chemin sans le préfixe de langue : « /en/credit » → « credit », « /en » → « ». */
    public static function cheminSansLangue(string $chemin): string
    {
        $chemin = trim($chemin, '/');

        return $chemin === 'en' ? '' : (str_starts_with($chemin, 'en/') ? substr($chemin, 3) : $chemin);
    }

    /** La page courante dans une autre langue, requête comprise (sélecteur de langue, balises hreflang). */
    public static function urlPageCourante(string $langue): string
    {
        $requete = request();
        $chemin = self::cheminSansLangue($requete->path());
        $racine = rtrim($requete->root(), '/');
        $adresse = $racine.($langue === 'en' ? '/en' : '').($chemin === '' ? ($langue === 'en' ? '' : '/') : '/'.$chemin);
        $requeteChaine = $requete->getQueryString();

        return $adresse.($requeteChaine ? '?'.$requeteChaine : '');
    }

    // --- Contenu affiché en français faute de version anglaise (bandeau « not yet available in English ») ---

    private static bool $contenuNonTraduit = false;

    public static function signalerNonTraduit(bool $nonTraduit = true): void
    {
        self::$contenuNonTraduit = $nonTraduit && self::estAnglais();
    }

    public static function contenuNonTraduit(): bool
    {
        return self::$contenuNonTraduit && self::estAnglais();
    }

    /** Un champ traduit a-t-il une valeur dans la langue courante ? (sinon : texte français et bandeau) */
    public static function traduit(object $modele, string $champ): bool
    {
        return ! self::estAnglais() || filled(trim(strip_tags((string) $modele->getTranslation($champ, 'en', false))));
    }

    /**
     * Langue dans laquelle afficher le contenu principal d'un élément : la langue courante si ce champ y est rempli, sinon
     * le français (et le bandeau « not yet available in English » est demandé).
     */
    public static function langueDuContenu(object $modele, string $champ): string
    {
        if (self::traduit($modele, $champ)) {
            return self::courante();
        }
        self::signalerNonTraduit();

        return self::PAR_DEFAUT;
    }

    /**
     * Liens internes d'un contenu écrit dans l'éditeur (href="/x", toujours relatifs au site) dans la langue courante :
     * /x devient /en/x en anglais (adresses hors langue exceptées). Sans effet en français.
     */
    public static function liensDansLaLangue(string $html): string
    {
        if (! self::estAnglais() || $html === '') {
            return $html;
        }

        return preg_replace_callback('#(href=["\'])(/(?!/)[^"\']*)#', fn (array $m) => $m[1].self::formaterChemin($m[2]), $html);
    }
}
