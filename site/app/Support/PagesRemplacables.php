<?php

namespace App\Support;

use App\Models\PageSite;
use Illuminate\Support\Str;

/**
 * Pages du site écrites dans le code (gabarits resources/views/pages/*) que l'on peut reprendre dans l'éditeur visuel,
 * à la même adresse. La page reprise est servie à la place du gabarit dès qu'elle est publiée
 * (App\Http\Middleware\ServirPageEditeur) ; dépubliée ou mise à la corbeille, le gabarit reprend la main.
 *
 * Reprise (importer) : le gabarit est rendu avec le drapeau enReprise() ; les directives @bloc écrivent alors le
 * repère de leur bloc de données (simulateurs, carte, formulaires, listes) et @jeton le jeton ({telephone}) au lieu de
 * la valeur. Tout nouveau morceau d'une page tiré de la base ou interactif doit donc passer par @bloc, et toute
 * valeur des Paramètres par @jeton : sinon il serait figé dans la page reprise.
 */
class PagesRemplacables
{
    /** slug de l'éditeur => [adresse, gabarit, nom, rubrique du menu] (l'accueil : slug « accueil », adresse /). */
    public const PAGES = [
        'accueil' => ['/', 'pages.accueil', 'Accueil', ''],
        'credit' => ['/credit', 'pages.credit', 'Crédit', 'credit'],
        'epargne' => ['/epargne', 'pages.epargne', 'Épargne', 'epargne'],
        'services' => ['/services', 'pages.services', 'Services', 'services'],
        'qui-sommes-nous' => ['/qui-sommes-nous', 'pages.qui-sommes-nous', 'Qui sommes-nous', 'apropos'],
        'agences' => ['/agences', 'pages.agences', 'Agences', 'agences'],
        'actualites' => ['/actualites', 'pages.actualites', 'Actualités', 'actualites'],
        'demande' => ['/demande', 'pages.demande', 'Demande et suivi', ''],
        'faq' => ['/faq', 'pages.faq', 'Questions fréquentes', ''],
        'contact' => ['/contact', 'pages.contact', 'Contact', ''],
        'documents' => ['/documents', 'pages.documents', 'Documents', ''],
        'recrutements' => ['/recrutements', 'pages.recrutements', 'Recrutements', 'apropos'],
        'conditions-tarifaires' => ['/conditions-tarifaires', 'pages.conditions-tarifaires', 'Conditions tarifaires', ''],
        'mentions-legales' => ['/mentions-legales', 'pages.mentions-legales', 'Mentions légales', ''],
        'confidentialite' => ['/confidentialite', 'pages.confidentialite', 'Confidentialité', ''],
    ];

    private static bool $reprise = false;

    public static function enReprise(): bool
    {
        return self::$reprise;
    }

    /** Rendu d'un gabarit pour l'éditeur : @bloc et @jeton y écrivent leurs repères (aussi : corps des fiches produits). */
    public static function pendantReprise(callable $rendu): string
    {
        self::$reprise = true;
        try {
            return (string) $rendu();
        } finally {
            self::$reprise = false;
        }
    }

    public static function existe(?string $slug): bool
    {
        return $slug !== null && array_key_exists($slug, self::PAGES);
    }

    /** Slug de la page reprenable servie à une adresse (« / » ou « credit »…), sinon null. */
    public static function slugPourChemin(string $chemin): ?string
    {
        $chemin = '/'.trim($chemin, '/');
        foreach (self::PAGES as $slug => [$adresse]) {
            if ($adresse === $chemin) {
                return $slug;
            }
        }

        return null;
    }

    public static function chemin(string $slug): string
    {
        return self::PAGES[$slug][0];
    }

    public static function nom(string $slug): string
    {
        return self::PAGES[$slug][2];
    }

    public static function rubrique(string $slug): string
    {
        return self::PAGES[$slug][3] ?? '';
    }

    /** Pages pas encore dans l'éditeur (hors corbeille) : slug => nom. */
    public static function aReprendre(): array
    {
        $deja = PageSite::query()->whereIn('slug', array_keys(self::PAGES))->pluck('slug')->all();

        return collect(self::PAGES)->except($deja)->map(fn ($p) => $p[2])->all();
    }

    /**
     * Rend le gabarit d'une page pour l'éditeur : titre, description, HTML du contenu (repères des blocs, jetons,
     * adresses relatives, sans commentaires), nettoyé comme un enregistrement de l'éditeur.
     *
     * @return array{titre: string, description: string, html: string}
     */
    public static function importer(string $slug): array
    {
        abort_unless(self::existe($slug), 404);
        $html = self::pendantReprise(fn () => view(self::PAGES[$slug][1])->render());

        preg_match('/<title>(.*?)<\/title>/s', $html, $titre);
        preg_match('/<meta name="description" content="([^"]*)"/', $html, $description);
        $debut = strpos($html, '<main id="main">');
        $fin = strrpos($html, '</main>');
        abort_if($debut === false || $fin === false, 500, 'Contenu de la page introuvable');
        $contenu = substr($html, $debut + strlen('<main id="main">'), $fin - $debut - strlen('<main id="main">'));
        $contenu = (string) preg_replace('/<!--.*?-->/s', '', $contenu);

        $titre = html_entity_decode(trim($titre[1] ?? self::nom($slug)), ENT_QUOTES | ENT_HTML5);

        return [
            // « Crédit — ACEP Burkina » : le gabarit des pages de l'éditeur rajoute le nom du site
            'titre' => Str::of($titre)->replaceLast(' — ACEP Burkina', '')->toString(),
            'description' => html_entity_decode($description[1] ?? '', ENT_QUOTES | ENT_HTML5),
            'html' => trim(NettoyageHtml::html($contenu)),
        ];
    }
}
