<?php

namespace App\Models;

use App\Support\NettoyageHtml;
use App\Support\PagesRemplacables;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Routes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/**
 * Page du site construite avec l'éditeur visuel (écran « Pages »), publiée à l'adresse /{slug}.
 * Chaque langue a son brouillon (projet GrapesJS, HTML, CSS) et sa version en ligne ; « Publier » copie le brouillon
 * en ligne et garde une version restaurable (PageSiteVersion). HTML et CSS nettoyés à chaque enregistrement
 * (App\Support\NettoyageHtml). Corbeille de 30 jours, comme WordPress.
 */
#[Fillable(['titre', 'slug', 'meta_description', 'publie', 'publie_le', 'user_id'])]
class PageSite extends Model
{
    use HasTranslations, LogsActivity, MassPrunable, SoftDeletes;

    /** Langues modifiables dans l'éditeur (l'anglais viendra avec la version anglaise du site, étape 6). */
    public const LANGUES = ['fr' => 'Français', 'en' => 'English'];

    public const VERSIONS_GARDEES = 30;

    public const JOURS_CORBEILLE = 30;

    /** Premiers segments d'adresse réservés au fonctionnement du site. */
    public const RESERVEES = ['admin', 'livewire', 'filament', 'en', 'fr', 'storage', 'build', 'images', 'fonts', 'marque', 'up', 'vendor', 'css', 'js'];

    /** Adresse d'une page : minuscules, chiffres et tirets, hors adresses réservées (route déclarée en dernier). */
    public const MOTIF_SLUG = '(?!(?:admin|livewire|filament|en|fr|storage|build|images|fonts|marque|up|vendor|css|js)$)[a-z0-9]+(?:-[a-z0-9]+)*';

    protected $table = 'pages_site';

    public array $translatable = ['titre', 'meta_description', 'html', 'css', 'brouillon_html', 'brouillon_css', 'brouillon_projet'];

    protected function casts(): array
    {
        return ['publie' => 'boolean', 'publie_le' => 'datetime'];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(PageSiteVersion::class)->latest('created_at')->latest('id');
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Pages restées plus de 30 jours dans la corbeille : supprimées définitivement (model:prune). */
    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays(self::JOURS_CORBEILLE));
    }

    /** En ligne : publiée et date de mise en ligne passée. */
    public function scopePubliees(Builder $query): void
    {
        $query->where('publie', true)->where(fn (Builder $q) => $q->whereNull('publie_le')->orWhere('publie_le', '<=', now()));
    }

    public function scopeProgrammees(Builder $query): void
    {
        $query->where('publie', true)->where('publie_le', '>', now());
    }

    public function estEnLigne(): bool
    {
        return $this->publie && (! $this->publie_le || ! $this->publie_le->isFuture());
    }

    public function estProgrammee(): bool
    {
        return $this->publie && (bool) $this->publie_le?->isFuture();
    }

    /** « En ligne », « Programmée le 2 janvier à 08:00 », « Brouillon ». */
    public function etat(): string
    {
        return match (true) {
            $this->estProgrammee() => 'Programmée le '.$this->publie_le->locale('fr')->translatedFormat('j F à H:i'),
            $this->publie => 'En ligne',
            default => 'Brouillon',
        };
    }

    public function url(): string
    {
        return url($this->estReprise() ? PagesRemplacables::chemin($this->slug) : '/'.$this->slug);
    }

    /** Page du code reprise dans l'éditeur (servie à son adresse d'origine ; adresse non modifiable). */
    public function estReprise(): bool
    {
        return PagesRemplacables::existe($this->slug);
    }

    /**
     * Reprend une page du code dans l'éditeur : son gabarit devient le brouillon (repères des blocs de données, jetons).
     * Page déjà reprise : inchangée, sauf $remplacer (brouillon refait d'après le gabarit) ; à la corbeille : restaurée.
     */
    public static function reprendre(string $slug, bool $publier = false, bool $remplacer = false, ?int $auteur = null): self
    {
        $page = static::withTrashed()->where('slug', $slug)->first();
        $nouvelle = ! $page;
        if ($page?->trashed()) {
            $page->restore();
            $remplacer = true;
        }
        if ($nouvelle || $remplacer) {
            $import = PagesRemplacables::importer($slug);
            $page ??= new static(['slug' => $slug, 'user_id' => $auteur, 'publie' => false]);
            $page->setTranslation('titre', 'fr', $import['titre']);
            $page->setTranslation('meta_description', 'fr', mb_substr($import['description'], 0, 160));
            $page->setTranslation('brouillon_html', 'fr', $import['html']);
            $page->setTranslation('brouillon_css', 'fr', '');
            // Projet vide : l'éditeur part du HTML
            $page->setTranslation('brouillon_projet', 'fr', '');
            $page->save();
        }
        if ($publier) {
            $page->publier('fr', $auteur);
        }

        return $page;
    }

    /** Identifiant de l'enveloppe de la page (cadre de l'éditeur et page publique). */
    public function identifiantHtml(): string
    {
        return 'p-'.$this->slug;
    }

    /** Adresse déjà servie par une page du site écrite dans le code (/agences…) ou réservée : la page ne s'afficherait jamais. */
    public static function adresseOccupee(string $slug): bool
    {
        $slug = strtolower(trim($slug, '/'));
        if (in_array($slug, self::RESERVEES, true)) {
            return true;
        }

        return collect(Routes::getRoutes()->getRoutes())
            ->contains(fn (Route $r) => in_array('GET', $r->methods(), true)
                && $r->getName() !== 'pages-site.show'
                && strtolower(trim($r->uri(), '/')) === $slug);
    }

    /** Projet de l'éditeur d'une langue (tableau), ou null s'il n'a jamais été enregistré. */
    public function projet(string $langue): ?array
    {
        $projet = $this->getTranslation('brouillon_projet', $langue, false);

        return filled($projet) ? json_decode($projet, true) : null;
    }

    /** Le brouillon d'une langue diffère-t-il de la version en ligne ? */
    public function brouillonEnAttente(string $langue): bool
    {
        return $this->getTranslation('brouillon_html', $langue, false) !== $this->getTranslation('html', $langue, false)
            || $this->getTranslation('brouillon_css', $langue, false) !== $this->getTranslation('css', $langue, false);
    }

    /** Enregistre le brouillon d'une langue (contenu de l'éditeur, nettoyé). */
    public function enregistrerBrouillon(string $langue, string $html, string $css, array $projet): void
    {
        $this->setTranslation('brouillon_html', $langue, NettoyageHtml::html($html));
        $this->setTranslation('brouillon_css', $langue, NettoyageHtml::css($css));
        $this->setTranslation('brouillon_projet', $langue, json_encode($projet, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->save();
    }

    /** Met en ligne le brouillon d'une langue et garde une version. */
    public function publier(string $langue, ?int $auteur = null): void
    {
        $this->setTranslation('html', $langue, (string) $this->getTranslation('brouillon_html', $langue, false));
        $this->setTranslation('css', $langue, (string) $this->getTranslation('brouillon_css', $langue, false));
        $this->publie = true;
        $this->publie_le ??= now();
        $this->save();

        $this->versions()->create([
            'langue' => $langue,
            'html' => $this->getTranslation('html', $langue, false),
            'css' => $this->getTranslation('css', $langue, false),
            'projet' => $this->projet($langue),
            'user_id' => $auteur,
        ]);

        $this->elaguerVersions($langue, PageSiteVersion::PUBLICATION);
    }

    /**
     * Point de brouillon daté (bouton « Enregistrer » de l'éditeur, pas l'enregistrement automatique) : rien si le
     * brouillon est identique au dernier point gardé. 30 points de brouillon par langue, en plus des publications.
     */
    public function garderPointBrouillon(string $langue, ?int $auteur = null): void
    {
        $html = (string) $this->getTranslation('brouillon_html', $langue, false);
        $css = (string) $this->getTranslation('brouillon_css', $langue, false);
        $dernier = $this->versions()->where('langue', $langue)->first();
        if ($dernier && (string) $dernier->html === $html && (string) $dernier->css === $css) {
            return;
        }
        $this->versions()->create([
            'langue' => $langue,
            'type' => PageSiteVersion::BROUILLON,
            'html' => $html,
            'css' => $css,
            'projet' => $this->projet($langue),
            'user_id' => $auteur,
        ]);
        $this->elaguerVersions($langue, PageSiteVersion::BROUILLON);
    }

    private function elaguerVersions(string $langue, string $type): void
    {
        $this->versions()->where('langue', $langue)->where('type', $type)->skip(self::VERSIONS_GARDEES)->take(PHP_INT_MAX)->get()->each->delete();
    }

    /** Reprend une version dans le brouillon de sa langue (à republier). */
    public function restaurer(PageSiteVersion $version): void
    {
        abort_unless($version->page_site_id === $this->id, 404);
        $this->setTranslation('brouillon_html', $version->langue, (string) $version->html);
        $this->setTranslation('brouillon_css', $version->langue, (string) $version->css);
        $this->setTranslation('brouillon_projet', $version->langue, $version->projet ? json_encode($version->projet, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '');
        $this->save();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['titre', 'slug', 'meta_description', 'publie', 'publie_le'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
