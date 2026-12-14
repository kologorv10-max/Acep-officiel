<?php

namespace App\Support;

use App\Models\TexteSite;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Apparence › Textes du site : les textes fixes du site (boutons, libellés des formulaires, messages, en-tête et pied de
 * page…) écrits {{ __('…') }} dans le code, et leurs modifications faites au back office (table textes_site),
 * appliquées par-dessus le code par App\Support\ChargeurTextes. Clé = texte français d'origine.
 *
 * Les textes des pages se modifient dans l'éditeur visuel : les gabarits des pages reprises (resources/views/pages)
 * ne sont pas relevés. Les menus se modifient dans Apparence › Menus. Version anglaise : étape 6 (colonne en prête).
 */
class TextesSite
{
    private const CACHE = 'textes-site';

    /** Dossiers relevés (vues et classes du site public). */
    private const DOSSIERS = ['resources/views', 'app/Http', 'app/Models', 'app/Support'];

    /** Back office, e-mails, gabarits des pages reprises dans l'éditeur. */
    private const EXCLUS = '#resources/views/(filament|vendor|mail|pages)/#';

    /** Rubriques de l'écran : rubrique => débuts de chemins (premier trouvé), dans l'ordre de l'écran. */
    public const ZONES = [
        'En-tête et pied de page' => ['resources/views/partials/entete', 'resources/views/partials/pied', 'resources/views/partials/barre-mobile', 'resources/views/partials/menus/', 'resources/views/layouts/'],
        'Être rappelé et assistant' => ['resources/views/partials/tiroir-rappel', 'resources/views/partials/assistant', 'resources/views/partials/fiche/rappel'],
        'Formulaires' => ['resources/views/partials/blocs/demande', 'resources/views/partials/blocs/formulaire', 'resources/views/partials/sections/'],
        'Simulateurs' => ['resources/views/partials/fiche/simulateur', 'resources/views/partials/blocs/simulateur'],
        'Fiches produits' => ['resources/views/produits/', 'resources/views/partials/fiche/'],
        'Actualités' => ['resources/views/actualites/', 'resources/views/partials/carte-article', 'resources/views/partials/blocs/actualites'],
        'Blocs des pages' => ['resources/views/partials/'],
        'Page introuvable' => ['resources/views/errors/'],
    ];

    /** Chaîne PHP entre apostrophes (\' échappée). */
    private const CHAINE = "'((?:[^'\\\\]|\\\\.)*)'";

    /** Modifications d'une langue : clé => texte (gardées en cache, vidé à chaque modification). */
    public static function surcharges(string $langue): array
    {
        try {
            $toutes = Cache::rememberForever(self::CACHE, fn () => TexteSite::query()->get(['cle', 'fr', 'en'])
                ->map(fn (TexteSite $t) => ['cle' => $t->cle, 'fr' => $t->fr, 'en' => $t->en])->all());
        } catch (Throwable) {
            return [];   // base pas encore prête (installation, migrations)
        }

        return collect($toutes)->filter(fn (array $t) => filled($t[$langue] ?? null))
            ->mapWithKeys(fn (array $t) => [$t['cle'] => $t[$langue]])->all();
    }

    public static function oublier(): void
    {
        Cache::forget(self::CACHE);
        app('translator')->setLoaded([]);
    }

    /**
     * Lignes de l'écran : un texte par clé, avec son texte d'origine et son texte affiché.
     *
     * Anglais (étape 6c) : texte d'origine = traduction de lang/en.json, modifiable aussi.
     *
     * @return Collection<int, array{cle: string, zone: string, fr: string, fr_origine: string, modifie: bool, en: string, en_origine: string, en_modifie: bool}>
     */
    public static function catalogue(): Collection
    {
        $fr = self::surcharges('fr');
        $en = self::surcharges('en');
        $enOrigine = self::anglaisOrigine();

        return collect(self::zones())->map(fn (string $zone, string $cle) => [
            'cle' => (string) $cle,
            'zone' => $zone,
            'fr' => $fr[$cle] ?? (string) $cle,
            'fr_origine' => (string) $cle,
            'modifie' => isset($fr[$cle]) || isset($en[$cle]),
            'en' => $en[$cle] ?? ($enOrigine[$cle] ?? ''),
            'en_origine' => $enOrigine[$cle] ?? '',
            'en_modifie' => isset($en[$cle]),
        ])->values()
            // Rubriques dans l'ordre de ZONES (« Autres textes » en dernier), textes par ordre alphabétique
            ->sortBy([fn ($a, $b) => self::rang($a['zone']) <=> self::rang($b['zone']), fn ($a, $b) => strcoll($a['fr'], $b['fr'])])->values();
    }

    /** Rubrique de chaque clé proposée (relevé du code gardé en cache une journée ; vidé par oublierReleve()). */
    public static function zones(): array
    {
        return Cache::remember(self::CACHE.'-zones', now()->addDay(), function () {
            $zones = [];
            foreach (self::occurrences() as $cle => $chemins) {
                if (trim((string) $cle) !== '') {
                    $zones[$cle] = self::zone($chemins);
                }
            }

            return $zones;
        });
    }

    public static function oublierReleve(): void
    {
        Cache::forget(self::CACHE.'-zones');
    }

    /**
     * Fichiers où chaque texte apparaît (chemin relatif au projet).
     *
     * @return array<string, list<string>>
     */
    public static function occurrences(): array
    {
        $racine = str_replace(DIRECTORY_SEPARATOR, '/', base_path());
        $occurrences = [];
        foreach (self::DOSSIERS as $dossier) {
            foreach (File::allFiles(base_path($dossier)) as $fichier) {
                $chemin = str_replace(DIRECTORY_SEPARATOR, '/', $fichier->getPathname());
                if (preg_match(self::EXCLUS, $chemin) || ! str_ends_with($chemin, '.php')) {
                    continue;
                }
                $relatif = ltrim(str_replace($racine, '', $chemin), '/');
                foreach (self::extraire(File::get($chemin)) as $cle) {
                    $occurrences[$cle][] = $relatif;
                }
            }
        }

        return array_map(fn (array $chemins) => array_values(array_unique($chemins)), $occurrences);
    }

    /** Chaînes littérales passées à __() (y compris dans un ternaire : condition ? « a » : « b »). */
    public static function extraire(string $code): array
    {
        $c = self::CHAINE;
        preg_match_all('/(?<![\w>])__\(\s*'.$c.'/', $code, $directes);
        preg_match_all('/(?<![\w>])__\(\s*\$[\w>-]+(?:\(\))?\s*(?:===\s*[\w:\\\\\']+\s*)?\?\s*'.$c.'\s*:\s*'.$c.'/', $code, $ternaires);

        return array_map(
            fn (string $cle) => str_replace(["\\'", '\\\\'], ["'", '\\'], $cle),
            [...$directes[1], ...$ternaires[1], ...$ternaires[2]],
        );
    }

    private static function rang(string $zone): int
    {
        $rang = array_search($zone, array_keys(self::ZONES), true);

        return $rang === false ? PHP_INT_MAX : $rang;
    }

    private static function zone(array $chemins): string
    {
        foreach (self::ZONES as $zone => $motifs) {
            foreach ($motifs as $motif) {
                foreach ($chemins as $chemin) {
                    if (str_starts_with($chemin, $motif)) {
                        return $zone;
                    }
                }
            }
        }

        return 'Autres textes';
    }

    /** Paramètres d'un texte (:n, :count…) : ils doivent rester dans le texte modifié. */
    public static function parametres(string $texte): array
    {
        preg_match_all('/:[a-z][a-z0-9_]*/i', $texte, $m);
        $parametres = array_unique($m[0]);
        sort($parametres);

        return $parametres;
    }

    /** Enregistre le texte affiché d'une clé (vide ou égal à l'origine : texte d'origine). Balises retirées. */
    public static function modifier(string $cle, ?string $fr, string|false|null $en = false): void
    {
        $fr = filled($fr) ? trim(strip_tags($fr)) : null;
        $fr = $fr === $cle || $fr === '' ? null : $fr;

        $texte = TexteSite::pourCle($cle);
        // Anglais (false = inchangé) : égal à la traduction d'origine ou vide = pas de surcharge
        if ($en !== false) {
            $en = filled($en) ? trim(strip_tags($en)) : null;
            $texte->en = $en === (self::anglaisOrigine()[$cle] ?? null) || $en === '' ? null : $en;
        }
        if ($fr === null && blank($texte->en)) {
            $texte->exists && $texte->delete();

            return;
        }
        $texte->fill(['fr' => $fr])->save();
    }

    /** Traductions anglaises d'origine (lang/en.json, sans les modifications du back office). */
    public static function anglaisOrigine(): array
    {
        static $traductions;

        return $traductions ??= json_decode((string) @file_get_contents(lang_path('en.json')), true) ?: [];
    }
}
