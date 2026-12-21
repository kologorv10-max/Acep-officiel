<?php

namespace App\Models\Concerns;

use App\Http\Controllers\ContenuEditeurController;
use App\Models\ImageSite;
use App\Models\PageSiteVersion;
use App\Models\User;
use App\Models\VersionContenu;
use App\Support\BlocsDynamiques;
use App\Support\Jetons;
use App\Support\Langues;
use App\Support\NettoyageHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Contenu écrit dans l'éditeur visuel, comme les articles de WordPress (actualités, fiches produits) : la colonne
 * « contenu » est la version en ligne ; l'éditeur enregistre un brouillon (HTML, CSS, projet GrapesJS) que « Publier »
 * met en ligne en gardant une version (VersionContenu, 30 par langue). HTML et CSS nettoyés (NettoyageHtml).
 * Aussi : image de la médiathèque (image_id), auteur, corbeille de 30 jours.
 *
 * Le modèle déclare en traduits : contenu, css, brouillon_html, brouillon_css, brouillon_projet.
 */
trait ContenuEditeur
{
    use Prunable, SoftDeletes;

    public const VERSIONS_GARDEES = 30;

    public const JOURS_CORBEILLE = 30;

    public function versions(): MorphMany
    {
        return $this->morphMany(VersionContenu::class, 'contenu')->latest('created_at')->latest('id');
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Image mise en avant, choisie dans la médiathèque. */
    public function imageSite(): BelongsTo
    {
        return $this->belongsTo(ImageSite::class, 'image_id');
    }

    /** Adresse de l'image : médiathèque, sinon l'ancien fichier de public/images. */
    public function adresseImage(): ?string
    {
        if ($this->image_id && $adresse = $this->imageSite?->adresse()) {
            return $adresse;
        }

        return $this->image ? asset('images/'.$this->image) : null;
    }

    /** Texte alternatif de l'image : celui de l'élément, sinon la description de l'image dans la médiathèque. */
    public function texteAlternatif(): string
    {
        return (string) ($this->image_alt ?: ($this->image_id ? $this->imageSite?->description : ''));
    }

    /** Éléments restés plus de 30 jours dans la corbeille : supprimés définitivement (model:prune). */
    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays(self::JOURS_CORBEILLE));
    }

    /** Versions supprimées avec l'élément (suppression définitive ou purge de la corbeille). */
    protected static function bootContenuEditeur(): void
    {
        static::forceDeleted(fn ($modele) => $modele->versions()->delete());
    }

    public function projet(string $langue): ?array
    {
        $projet = $this->getTranslation('brouillon_projet', $langue, false);

        return filled($projet) ? json_decode($projet, true) : null;
    }

    /** Le brouillon diffère-t-il de la version en ligne ? */
    public function brouillonEnAttente(string $langue): bool
    {
        return filled($this->getTranslation('brouillon_html', $langue, false))
            && ($this->getTranslation('brouillon_html', $langue, false) !== $this->getTranslation('contenu', $langue, false)
                || (string) $this->getTranslation('brouillon_css', $langue, false) !== (string) $this->getTranslation('css', $langue, false));
    }

    public function enregistrerBrouillon(string $langue, string $html, string $css, ?array $projet): void
    {
        $this->setTranslation('brouillon_html', $langue, NettoyageHtml::html($html));
        $this->setTranslation('brouillon_css', $langue, NettoyageHtml::css($css));
        $this->setTranslation('brouillon_projet', $langue, $projet ? json_encode($projet, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '');
        $this->save();
    }

    /** Met en ligne le brouillon (et rend l'élément visible), garde une version. */
    public function publier(string $langue, ?int $auteur = null): void
    {
        $this->setTranslation('contenu', $langue, (string) $this->getTranslation('brouillon_html', $langue, false));
        $this->setTranslation('css', $langue, (string) $this->getTranslation('brouillon_css', $langue, false));
        $this->publie = true;
        if (in_array('publie_le', $this->getFillable(), true)) {
            $this->publie_le ??= now();
        }
        $this->save();

        $this->versions()->create([
            'langue' => $langue,
            'html' => $this->getTranslation('contenu', $langue, false),
            'css' => $this->getTranslation('css', $langue, false),
            'projet' => $this->projet($langue),
            'champs' => $this->champsDeVersion($langue),
            'user_id' => $auteur,
        ]);
        $this->elaguerVersions($langue, PageSiteVersion::PUBLICATION);
    }

    /** Point de brouillon daté (« Enregistrer » manuel), sauf s'il est identique au dernier point gardé. */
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
            'champs' => $this->champsDeVersion($langue),
            'user_id' => $auteur,
        ]);
        $this->elaguerVersions($langue, PageSiteVersion::BROUILLON);
    }

    private function elaguerVersions(string $langue, string $type): void
    {
        $this->versions()->where('langue', $langue)->where('type', $type)->skip(self::VERSIONS_GARDEES)->take(PHP_INT_MAX)->get()->each->delete();
    }

    /** Champs du haut de la page gardés avec chaque version : textes de la langue et image. */
    private function champsDeVersion(string $langue): array
    {
        return collect(ContenuEditeurController::CHAMPS[static::class] ?? [])
            ->mapWithKeys(fn (string $champ) => [$champ => $this->getTranslation($champ, $langue, false)])
            ->put('image_id', $this->image_id)->put('image_alt', $this->getTranslation('image_alt', $langue, false))->all();
    }

    /**
     * Reprend une version dans le brouillon (à republier). $avecChamps : titre, accroche et image aussi — ils ne passent
     * pas par le brouillon, le site les affiche aussitôt.
     */
    public function restaurer(VersionContenu $version, bool $avecChamps = false): void
    {
        abort_unless($version->contenu_type === $this->getMorphClass() && (int) $version->contenu_id === (int) $this->getKey(), 404);
        $this->setTranslation('brouillon_html', $version->langue, (string) $version->html);
        $this->setTranslation('brouillon_css', $version->langue, (string) $version->css);
        $this->setTranslation('brouillon_projet', $version->langue, $version->projet ? json_encode($version->projet, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '');
        foreach ($avecChamps ? (array) $version->champs : [] as $champ => $valeur) {
            if ($champ === 'image_id') {
                $this->image_id = ImageSite::whereKey($valeur)->exists() ? $valeur : $this->image_id;
            } elseif ($champ === 'image_alt' || in_array($champ, ContenuEditeurController::CHAMPS[static::class] ?? [], true)) {
                $this->setTranslation($champ, $version->langue, $valeur);
            }
        }
        $this->save();
    }

    /**
     * HTML affiché : nettoyé encore une fois (un texte peut avoir été écrit hors de l'éditeur : données de départ, ligne
     * de commande), jetons remplacés par les Réglages, repères des blocs de données par leur contenu à jour.
     */
    public static function htmlAffiche(?string $html): string
    {
        return BlocsDynamiques::remplacer(Jetons::remplacer(Langues::liensDansLaLangue(NettoyageHtml::html((string) $html))));
    }
}
