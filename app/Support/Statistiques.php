<?php

namespace App\Support;

use App\Models\Demande;
use App\Models\QuestionAssistant;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Statistiques de fréquentation du site public (écran Site web › Statistiques), mesurées par le serveur : aucun
 * cookie, aucun script, aucun service extérieur, aucune adresse IP conservée.
 *
 * - Page vue comptée : GET d'une page publique en HTML (réponse 200), hors robots, hors personnel connecté au back
 *   office, hors préchargement du navigateur. Compteur par jour, chemin, langue, appareil et provenance.
 * - Visiteurs différents : empreinte du jour = sha256(sel aléatoire du jour + IP + navigateur), gardée jusqu'à la nuit
 *   suivante seulement (consolider() compte puis supprime les empreintes et le sel ne se retrouve plus : impossible de
 *   suivre quelqu'un d'un jour à l'autre).
 * - Conservation : 25 mois (consolider()).
 */
class Statistiques
{
    public const MOIS_CONSERVATION = 25;

    private const ROBOTS = '/bot|crawl|spider|slurp|archiver|facebookexternalhit|whatsapp|telegram|preview|headless|lighthouse|pingdom|uptime|monitor|curl|wget|python|java\/|go-http|okhttp|axios|node-fetch|php|scrapy|semrush|ahrefs|mj12/i';

    /** Provenance : domaine (fin du nom) => libellé. */
    private const SOURCES = [
        'google.' => 'Google', 'bing.com' => 'Bing', 'yahoo.' => 'Yahoo', 'duckduckgo.com' => 'DuckDuckGo', 'ecosia.org' => 'Ecosia',
        'facebook.com' => 'Facebook', 'fb.com' => 'Facebook', 'fb.me' => 'Facebook', 'instagram.com' => 'Instagram',
        'whatsapp.com' => 'WhatsApp', 'wa.me' => 'WhatsApp', 'linkedin.com' => 'LinkedIn', 'lnkd.in' => 'LinkedIn',
        't.co' => 'X (Twitter)', 'twitter.com' => 'X (Twitter)', 'x.com' => 'X (Twitter)', 'youtube.com' => 'YouTube',
        'tiktok.com' => 'TikTok', 'telegram.org' => 'Telegram', 't.me' => 'Telegram',
    ];

    public const DIRECT = 'Accès direct';

    public const INTERNE = 'Navigation dans le site';

    public static function doitCompter(Request $requete, Response $reponse): bool
    {
        return $requete->isMethod('GET')
            && $reponse->getStatusCode() === 200
            && str_contains((string) $reponse->headers->get('Content-Type'), 'text/html')
            && ! $requete->expectsJson()
            && ! in_array(strtolower((string) ($requete->headers->get('Sec-Purpose') ?? $requete->headers->get('Purpose'))), ['prefetch', 'prefetch;prerender'], true)
            && ! self::estRobot((string) $requete->userAgent())
            && ! auth()->check();
    }

    public static function estRobot(string $navigateur): bool
    {
        return $navigateur === '' || (bool) preg_match(self::ROBOTS, $navigateur);
    }

    public static function appareil(string $navigateur): string
    {
        return match (true) {
            (bool) preg_match('/iPad|Tablet|Tab\b|Kindle|Silk|(Android(?!.*Mobile))/i', $navigateur) => 'tablette',
            (bool) preg_match('/Mobi|iPhone|iPod|Android|Opera Mini|IEMobile/i', $navigateur) => 'telephone',
            default => 'ordinateur',
        };
    }

    /** Provenance d'une page vue : paramètre utm_source, sinon le site d'où vient le visiteur (Referer). */
    public static function source(Request $requete): string
    {
        if (filled($utm = $requete->query('utm_source')) && is_string($utm)) {
            $utm = Str::lower(trim($utm));
            foreach (self::SOURCES as $domaine => $libelle) {
                if (Str::lower($libelle) === $utm || str_starts_with($domaine, $utm.'.')) {
                    return $libelle;
                }
            }

            return Str::limit(Str::ucfirst(preg_replace('/[^\pL\pN ._-]/u', '', $utm)), 60, '');
        }

        $hote = Str::lower((string) parse_url((string) $requete->headers->get('referer'), PHP_URL_HOST));
        if ($hote === '') {
            return self::DIRECT;
        }
        if ($hote === Str::lower($requete->getHost())) {
            return self::INTERNE;
        }
        $hote = (string) preg_replace('/^(www|m|l|lm|mobile|web)\./', '', $hote);
        foreach (self::SOURCES as $domaine => $libelle) {
            if (str_ends_with($domaine, '.') ? str_starts_with($hote, $domaine) || str_contains($hote, '.'.$domaine) : ($hote === $domaine || str_ends_with($hote, '.'.$domaine))) {
                return $libelle;
            }
        }

        return Str::limit($hote, 60, '');
    }

    /** Enregistre une page vue (appelé après l'envoi de la réponse ; une erreur ne doit jamais gêner le visiteur). */
    public static function enregistrer(Request $requete): void
    {
        try {
            $jour = now()->toDateString();
            // Langue lue dans l'adresse : DefinirLangue a déjà rétabli la langue précédente quand terminate() est appelé
            $brut = trim($requete->path(), '/');
            $langue = $brut === 'en' || str_starts_with($brut, 'en/') ? 'en' : 'fr';
            $chemin = Str::limit('/'.ltrim(Langues::cheminSansLangue($requete->path()), '/'), 190, '');
            DB::table('statistiques_pages')->upsert(
                [['jour' => $jour, 'chemin' => $chemin, 'langue' => $langue, 'appareil' => self::appareil((string) $requete->userAgent()), 'source' => self::source($requete), 'vues' => 1]],
                ['jour', 'chemin', 'langue', 'appareil', 'source'],
                ['vues' => DB::raw('vues + 1')],
            );
            $sel = Cache::remember('statistiques-sel-'.$jour, now()->addDays(2), fn () => Str::random(40));
            DB::table('statistiques_empreintes')->insertOrIgnore([
                'jour' => $jour, 'empreinte' => hash('sha256', $sel.'|'.$requete->ip().'|'.$requete->userAgent()),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Chaque nuit : visiteurs différents des jours passés comptés dans statistiques_jours, puis empreintes et sels de
     * ces jours supprimés ; statistiques de plus de 25 mois supprimées.
     */
    public static function consolider(): int
    {
        $aujourdhui = now()->toDateString();
        $jours = DB::table('statistiques_empreintes')->where('jour', '<', $aujourdhui)
            ->selectRaw('jour, count(*) as n')->groupBy('jour')->get();
        foreach ($jours as $j) {
            $jour = CarbonImmutable::parse($j->jour)->toDateString();
            DB::table('statistiques_jours')->upsert([['jour' => $jour, 'visiteurs' => $j->n]], ['jour'], ['visiteurs']);
            DB::table('statistiques_empreintes')->where('jour', $j->jour)->delete();
            Cache::forget('statistiques-sel-'.$jour);
        }
        $limite = now()->subMonths(self::MOIS_CONSERVATION)->toDateString();
        DB::table('statistiques_pages')->where('jour', '<', $limite)->delete();
        DB::table('statistiques_jours')->where('jour', '<', $limite)->delete();

        return $jours->count();
    }

    // ----- Lecture (écran Statistiques) -----

    /** Périodes proposées : clé => [libellé, nombre de jours]. */
    public const PERIODES = ['7' => ['7 derniers jours', 7], '30' => ['30 derniers jours', 30], '90' => ['3 derniers mois', 90], '365' => ['12 derniers mois', 365]];

    /** Premier jour de la période (aujourd'hui compris). */
    public static function debut(int $jours): string
    {
        return now()->subDays($jours - 1)->toDateString();
    }

    private static function pages(int $jours)
    {
        return DB::table('statistiques_pages')->where('jour', '>=', self::debut($jours));
    }

    /** Visiteurs différents d'un jour (aujourd'hui : empreintes en cours). @return array<string, int> jour => visiteurs */
    public static function visiteursParJour(int $jours): array
    {
        $debut = self::debut($jours);
        $passes = DB::table('statistiques_jours')->where('jour', '>=', $debut)->pluck('visiteurs', 'jour')
            ->mapWithKeys(fn ($n, $j) => [CarbonImmutable::parse($j)->toDateString() => (int) $n]);
        $enCours = DB::table('statistiques_empreintes')->where('jour', '>=', $debut)->selectRaw('jour, count(*) as n')->groupBy('jour')->pluck('n', 'jour')
            ->mapWithKeys(fn ($n, $j) => [CarbonImmutable::parse($j)->toDateString() => (int) $n]);

        return $passes->merge($enCours)->all();
    }

    /** Pages vues par jour. @return array<string, int> */
    public static function vuesParJour(int $jours): array
    {
        return self::pages($jours)->selectRaw('jour, sum(vues) as n')->groupBy('jour')->pluck('n', 'jour')
            ->mapWithKeys(fn ($n, $j) => [CarbonImmutable::parse($j)->toDateString() => (int) $n])->all();
    }

    /**
     * Série jour par jour (ou semaine par semaine au-delà de 90 jours) : [[libellé, visiteurs, vues], …].
     *
     * @return list<array{0: string, 1: int, 2: int}>
     */
    public static function serie(int $jours): array
    {
        $visiteurs = self::visiteursParJour($jours);
        $vues = self::vuesParJour($jours);
        $parSemaine = $jours > 90;
        $serie = [];
        for ($d = CarbonImmutable::parse(self::debut($jours)); $d->lte(today()); $d = $d->addDay()) {
            $cle = $parSemaine ? $d->startOfWeek()->toDateString() : $d->toDateString();
            $serie[$cle] ??= [$parSemaine ? 'Semaine du '.$d->startOfWeek()->locale('fr')->translatedFormat('j M') : $d->locale('fr')->translatedFormat('D j M'), 0, 0];
            $serie[$cle][1] += $visiteurs[$d->toDateString()] ?? 0;
            $serie[$cle][2] += $vues[$d->toDateString()] ?? 0;
        }

        return array_values($serie);
    }

    /** Chiffres de la période : visiteurs (somme des visiteurs de chaque jour), pages vues, demandes, questions. */
    public static function totaux(int $jours): array
    {
        $debut = self::debut($jours);

        return [
            'visiteurs' => array_sum(self::visiteursParJour($jours)),
            'vues' => (int) self::pages($jours)->sum('vues'),
            'demandes' => Demande::where('created_at', '>=', $debut)->count(),
            'questions' => QuestionAssistant::where('created_at', '>=', $debut)->count(),
        ];
    }

    /** Nom lisible d'une page d'après son chemin (page du site, fiche, actualité, offre, page de l'éditeur). */
    public static function nomPage(string $chemin): string
    {
        static $noms = null;
        $noms ??= collect(PagesRemplacables::PAGES)->mapWithKeys(fn (array $p) => [$p[0] => $p[2]])->all();
        if (isset($noms[$chemin])) {
            return $noms[$chemin];
        }
        $morceaux = explode('/', trim($chemin, '/'));
        $nom = match (count($morceaux) === 2 ? $morceaux[0] : '') {
            'produits' => \App\Models\Produit::withTrashed()->where('slug', $morceaux[1])->first()?->nom,
            'actualites' => \App\Models\Article::withTrashed()->where('slug', $morceaux[1])->first()?->titre,
            'recrutements' => \App\Models\OffreEmploi::where('slug', $morceaux[1])->first()?->titre,
            default => count($morceaux) === 1 ? \App\Models\PageSite::withTrashed()->where('slug', $morceaux[0])->first()?->titre : null,
        };

        return filled($nom) ? (string) $nom : $chemin;
    }

    /** Répartition des pages vues selon une colonne : [[valeur, vues, pourcentage], …], les plus vues d'abord. */
    public static function repartition(int $jours, string $colonne, int $limite = 10, bool $sansInterne = false): array
    {
        abort_unless(in_array($colonne, ['chemin', 'source', 'appareil', 'langue'], true), 500);
        $requete = self::pages($jours)->when($sansInterne, fn ($q) => $q->where('source', '!=', self::INTERNE));
        $total = (int) (clone $requete)->sum('vues');
        if ($total === 0) {
            return [];
        }

        return (clone $requete)->selectRaw("$colonne as valeur, sum(vues) as n")->groupBy($colonne)->orderByDesc('n')->limit($limite)->get()
            ->map(fn ($l) => [(string) $l->valeur, (int) $l->n, round($l->n * 100 / $total)])->all();
    }
}
