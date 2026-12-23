<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Images du site servies à la taille de l'écran (audit du 19/12/2026, 3G lente) : à l'affichage, chaque <img> reçoit ses
 * dimensions, ses versions réduites (srcset) et, hors du premier écran, un chargement différé. Rien à écrire dans les
 * gabarits ni dans les pages de l'éditeur.
 * - images de public/images : versions de VIGNETTES, produites par « php artisan images:vignettes » (versionnées, avec
 *   l'index des dimensions) : à relancer après l'ajout d'une image ;
 * - médiathèque : conversion « moyenne » (800 px) déjà produite au dépôt.
 */
class ImagesAdaptees
{
    public const LARGEURS = [96, 192, 400, 800];

    public const VIGNETTES = 'images/vignettes';

    private static ?array $index = null;

    /** @return array<string, array{0: int, 1: int, 2: list<int>, 3?: string}> chemin => [largeur, hauteur, largeurs des vignettes, empreinte] */
    public static function index(): array
    {
        $fichier = public_path(self::VIGNETTES.'/index.json');

        return self::$index ??= is_file($fichier) ? (array) json_decode((string) file_get_contents($fichier), true) : [];
    }

    public static function appliquer(string $html): string
    {
        // Premier écran (première section du contenu, et logo de l'en-tête : première image de la page) : pas de chargement
        // différé pour une image prioritaire ou de petite taille connue ; les autres le sont, pour être prises à leur taille
        $debut = strpos($html, '<main');
        $premiere = 0;
        $fin = $debut === false ? 0 : (strpos($html, '</section>', $debut) ?: $debut);

        return preg_replace_callback('/<img\b[^>]*>/i', function (array $m) use ($debut, $fin, &$premiere) {
            [$balise, $position] = $m[0];

            return self::balise($balise, ($position > (int) $debut && $position < $fin) || $premiere++ === 0);
        }, $html, flags: PREG_OFFSET_CAPTURE) ?? $html;
    }

    private static function balise(string $balise, bool $premierEcran): string
    {
        if (! preg_match('/\ssrc="([^"]+)"/', $balise, $src) || str_contains($balise, ' srcset=')) {
            return $balise;
        }
        $image = self::image(html_entity_decode($src[1]));
        // Photo de public/images : son empreinte dans l'adresse (le navigateur garde les images 30 jours ; une photo
        // remplacée sous le même nom serait sinon encore affichée dans son ancienne version)
        if ($image && ($empreinte = $image[3] ?? null) && ! str_contains($src[1], '?')) {
            $balise = str_replace($src[0], ' src="'.$src[1].'?v='.$empreinte.'"', $balise);
            $src[1] .= '?v='.$empreinte;
        }
        $classe = preg_match('/\sclass="([^"]*)"/', $balise, $c) ? ' '.$c[1].' ' : ' ';
        $ajouts = '';
        $differe = str_contains($balise, 'loading="lazy"');
        $tailles = preg_match('/\swidth="(\d+)"/', $balise, $l) ? $l[1].'px' : self::tailles($classe);
        $prioritaire = $premierEcran && (str_contains($balise, 'fetchpriority="high"') || preg_match('/^\d+px$/', $tailles));
        if (! $prioritaire && ! str_contains($balise, ' loading=')) {
            $ajouts .= ' loading="lazy"';
            $differe = true;
        }
        if (! str_contains($balise, ' decoding=')) {
            $ajouts .= ' decoding="async"';
        }
        // Une hauteur fixée sans largeur (« h-9 » seul) serait déformée par des dimensions écrites
        $dimensionnable = (bool) preg_match('/\s(?:w-|size-|w-auto)/', $classe) || ! preg_match('/\s(?:[a-z]+:)?(?:max-)?h-/', $classe);
        if ($image && $dimensionnable && ! str_contains($balise, ' style=')) {
            [$largeur, $hauteur, $versions] = $image;
            if (! str_contains($balise, ' width=')) {
                $ajouts .= ' width="'.$largeur.'" height="'.$hauteur.'"';
            }
            if ($versions) {
                $versions[$src[1]] = $largeur;
                $ajouts .= ' srcset="'.implode(', ', array_map(fn ($adresse, $l) => $adresse.' '.$l.'w', array_keys($versions), $versions)).'"'
                    // « auto » : le navigateur prend la largeur réellement affichée (images différées seulement)
                    .' sizes="'.($differe ? 'auto, ' : '').$tailles.'"';
            }
        }

        return $ajouts === '' ? $balise : preg_replace('/\s*\/?>$/', $ajouts.'>', $balise);
    }

    /** Largeur affichée d'après les classes Tailwind (« w-8 », « w-[26px] », « md:w-14 ») ; sinon la moitié d'un ordinateur. */
    private static function tailles(string $classe): string
    {
        $px = fn (string $v) => str_starts_with($v, '[') ? (int) trim($v, '[]px') : (int) round((float) $v * 4);
        if (preg_match_all('/\s(?:(?:sm|md|lg|xl):)?(?:w|size)-(\d+(?:\.5)?|\[\d+px\])(?=\s)/', str_replace(' ', '  ', $classe), $m) && $m[1]) {
            return max(array_map($px, $m[1])).'px';
        }

        return '(min-width: 1024px) 640px, 100vw';
    }

    /** @return array{0: int, 1: int, 2: array<string, int>, 3?: string}|null dimensions, versions réduites (adresse => largeur), empreinte */
    private static function image(string $adresse): ?array
    {
        $chemin = ltrim((string) parse_url($adresse, PHP_URL_PATH), '/');
        $hote = parse_url($adresse, PHP_URL_HOST);
        if ($hote && $hote !== request()->getHost() && $hote !== parse_url((string) config('app.url'), PHP_URL_HOST)) {
            return null;
        }
        if ($connue = self::index()[$chemin] ?? null) {
            [$l, $h, $largeurs] = $connue;
            $v = isset($connue[3]) ? '?v='.$connue[3] : '';

            return [$l, $h, collect($largeurs)->mapWithKeys(fn (int $w) => [asset(self::vignette($chemin, $w)).$v => $w])->all(), $connue[3] ?? null];
        }
        if (! str_starts_with($chemin, 'storage/') || str_contains($chemin, '..')) {
            return null;
        }

        // Médiathèque et logos déposés : dimensions lues une fois (le nom du fichier change avec l'image)
        return Cache::remember('image-adaptee:'.sha1($adresse), now()->addDay(), function () use ($chemin, $adresse) {
            $taille = is_file($f = public_path(urldecode($chemin))) ? @getimagesize($f) : false;
            if (! $taille || ! $taille[0]) {
                return null;
            }
            $moyenne = preg_replace('/-grande(\.\w+)$/', '-moyenne$1', $chemin);
            $versions = $moyenne !== $chemin && is_file($m = public_path(urldecode($moyenne))) && ($t = @getimagesize($m)) && $t[0] < $taille[0]
                ? [str_replace($chemin, $moyenne, $adresse) => $t[0]] : [];

            return [$taille[0], $taille[1], $versions];
        });
    }

    public static function vignette(string $chemin, int $largeur): string
    {
        return self::VIGNETTES.'/'.$largeur.'/'.preg_replace('/\.\w+$/', '.webp', substr($chemin, strlen('images/')));
    }
}
