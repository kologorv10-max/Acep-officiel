<?php

namespace App\Models;

use App\Support\NettoyageHtml;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Section modèle de l'éditeur visuel (≈ « Modèles » d'Elementor) : enregistrée depuis une page (icône signet de sa
 * barre d'outils), proposée ensuite dans les blocs (« Mes sections modèles »). Genre « page » : modèle de page entière
 * (fenêtre « Modèles » de l'éditeur, onglet « Mes modèles »). HTML et CSS nettoyés à chaque enregistrement. Écran
 * « Site web › Sections modèles » (renommer, modifier le contenu, exporter, importer).
 *
 * Copie libre (par défaut) : chaque usage pose une copie, modifiable dans la page. **Partagée** (« widget global »
 * d'Elementor) : la page ne garde qu'un repère <div data-acep-bloc="section" data-section="id"> (bloc de données
 * « section », partiel partials/blocs/section) ; la section se modifie dans son propre éditeur et change partout.
 * Une section partagée utilisée par une page ne peut être ni supprimée ni rendue libre (utilisations()).
 */
#[Fillable(['nom', 'genre', 'partage', 'description', 'html', 'css', 'user_id'])]
class SectionModele extends Model
{
    use LogsActivity;

    public const GENRES = ['section' => 'Section', 'page' => 'Page entière'];

    /** Format des fichiers d'export (écran Sections modèles : Exporter, Importer). */
    public const FORMAT_EXPORT = 'acep-modeles';

    protected $table = 'sections_modeles';

    protected $attributes = ['genre' => 'section', 'partage' => false];

    protected function casts(): array
    {
        return ['partage' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (SectionModele $section): void {
            $section->html = NettoyageHtml::html((string) $section->html);
            $section->css = NettoyageHtml::css((string) $section->css);
            // Une page entière n'est jamais partagée
            if ($section->genre === 'page') {
                $section->partage = false;
            }
        });
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Repère posé dans les pages pour une section partagée. */
    public function repere(): string
    {
        return '<div data-acep-bloc="section" data-section="'.$this->id.'"></div>';
    }

    /** Contenu complet (styles puis HTML), tel que l'éditeur le pose ou l'ouvre. */
    public function contenu(): string
    {
        return ($this->css ? '<style>'.$this->css.'</style>' : '').$this->html;
    }

    /** Bloc du panneau de l'éditeur (resources/js/editeur-pages/modeles.js). */
    public function pourEditeur(): array
    {
        return [
            'id' => 'modele-'.$this->id,
            'cle' => $this->id,
            'nom' => $this->nom,
            'genre' => $this->genre,
            'partage' => $this->partage,
            'description' => $this->description,
            // Partagée : le repère seul ; « copie » sert à « Détacher » (copie modifiable dans la page)
            'contenu' => $this->partage ? $this->repere() : $this->contenu(),
            'copie' => $this->partage ? $this->contenu() : null,
        ];
    }

    /**
     * Pages, actualités et fiches qui utilisent cette section partagée (en ligne ou en brouillon, toutes langues).
     *
     * @return list<string> libellés (« Page : Crédit »…)
     */
    public function utilisations(): array
    {
        $motif = '/\bdata-section="'.$this->id.'"/';
        $sources = [
            'Page' => [PageSite::withTrashed(), ['html', 'brouillon_html'], fn (PageSite $p) => (string) $p->titre],
            'Actualité' => [Article::query(), ['contenu', 'brouillon_html'], fn (Article $a) => (string) $a->titre],
            'Fiche' => [Produit::query(), ['contenu', 'brouillon_html'], fn (Produit $p) => (string) $p->nom],
        ];
        $liste = [];
        foreach ($sources as $sorte => [$requete, $colonnes, $nom]) {
            $requete->where(fn ($q) => collect($colonnes)->each(fn ($c) => $q->orWhere($c, 'like', '%data-section=%')))
                ->get()
                ->each(function (Model $modele) use ($colonnes, $motif, $sorte, $nom, &$liste) {
                    $textes = collect($colonnes)->flatMap(fn ($c) => (array) $modele->getTranslations($c));
                    if ($textes->contains(fn ($t) => preg_match($motif, (string) $t))) {
                        $liste[] = $sorte.' : '.$nom($modele);
                    }
                });
        }

        return $liste;
    }

    /** Fichier d'export (JSON) de sections modèles. */
    public static function exporter(iterable $sections): string
    {
        return (string) json_encode([
            'format' => self::FORMAT_EXPORT,
            'version' => 1,
            'exporte_le' => now()->toIso8601String(),
            'modeles' => collect($sections)->map(fn (SectionModele $s) => $s->only(['nom', 'genre', 'partage', 'description', 'html', 'css']))->values()->all(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Importe un fichier d'export : modèles créés (nettoyés à l'enregistrement), nom suivi de « (importé) » s'il existe
     * déjà. Les repères de sections partagées contenus dans un modèle sont retirés (leurs numéros viennent d'un autre site).
     *
     * @return int nombre de modèles importés
     *
     * @throws InvalidArgumentException fichier illisible ou d'un autre format
     */
    public static function importer(string $json, ?int $auteur = null): int
    {
        $donnees = json_decode($json, true);
        if (! is_array($donnees) || ($donnees['format'] ?? null) !== self::FORMAT_EXPORT || ! is_array($donnees['modeles'] ?? null)) {
            throw new InvalidArgumentException('Ce fichier n’est pas un export de modèles de l’éditeur.');
        }
        $modeles = array_values(array_filter($donnees['modeles'], fn ($m) => is_array($m)
            && is_string($m['nom'] ?? null) && trim(strip_tags($m['nom'])) !== '' && is_string($m['html'] ?? null) && trim($m['html']) !== ''));
        if (! $modeles) {
            throw new InvalidArgumentException('Aucun modèle à importer dans ce fichier.');
        }

        return DB::transaction(function () use ($modeles, $auteur) {
            foreach ($modeles as $m) {
                $nom = mb_substr(trim(strip_tags($m['nom'])), 0, 68);
                if (self::where('nom', $nom)->exists()) {
                    $nom .= ' (importé)';
                }
                self::create([
                    'nom' => $nom,
                    'genre' => array_key_exists((string) ($m['genre'] ?? ''), self::GENRES) ? $m['genre'] : 'section',
                    'partage' => (bool) ($m['partage'] ?? false),
                    'description' => is_string($m['description'] ?? null) ? mb_substr(trim(strip_tags($m['description'])), 0, 200) : null,
                    'html' => (string) preg_replace('/<div\b[^>]*\bdata-acep-bloc="section"[^>]*>\s*<\/div>/', '', $m['html']),
                    'css' => is_string($m['css'] ?? null) ? $m['css'] : '',
                    'user_id' => $auteur,
                ]);
            }

            return count($modeles);
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['nom', 'description', 'partage'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
