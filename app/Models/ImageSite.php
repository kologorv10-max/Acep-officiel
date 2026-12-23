<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * Image de la médiathèque (« Médias », comme WordPress), proposée dans l'éditeur visuel. Deux sortes :
 * - image déposée : fichier de la médiathèque (disque public), versions WebP créées à l'envoi (« grande » 1 600 px,
 *   « moyenne » 800 px) ;
 * - photo d'origine du site (origine = « images/… » de public/images) : sans copie ni conversion (déjà en WebP pour la
 *   plupart) ; importées par PhotosSiteSeeder.
 * La description (texte alternatif) est facultative ; elle est reprise quand l'image est placée dans une page.
 */
#[Fillable(['origine', 'description'])]
class ImageSite extends Model implements HasMedia
{
    use HasTranslations, InteractsWithMedia, LogsActivity;

    protected $table = 'images_site';

    public array $translatable = ['description'];

    public static function depuisFichier(UploadedFile $fichier): self
    {
        $image = self::create([]);
        $image->addMedia($fichier)->toMediaCollection('image');

        return $image->refresh();
    }

    public function registerMediaCollections(): void
    {
        // Disque public imposé : le disque par défaut (FILESYSTEM_DISK=local) est privé, l'image y répondait 403
        $this->addMediaCollection('image')->useDisk('public')->singleFile()->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('grande')->fit(Fit::Max, 1600, 1600)->format('webp')->nonQueued();
        $this->addMediaConversion('moyenne')->fit(Fit::Max, 800, 800)->format('webp')->nonQueued();
    }

    /** Adresse de la version optimisée (grande ou moyenne), à défaut de l'original. */
    public function adresse(string $conversion = 'grande'): ?string
    {
        if ($this->origine) {
            return asset($this->origine);
        }
        $media = $this->getFirstMedia('image');
        if (! $media) {
            return null;
        }

        return $media->hasGeneratedConversion($conversion) ? $media->getUrl($conversion) : $media->getUrl();
    }

    /** Chemins par lesquels une page cite cette image (« Utilisée dans… »). */
    public function chemins(): array
    {
        if ($this->origine) {
            return [$this->origine];
        }
        $media = $this->getFirstMedia('image');

        // Fichiers de la médiathèque rangés dans un dossier au numéro du fichier : /storage/{id}/…
        return $media ? ['/storage/'.$media->id.'/'] : [];
    }

    public function nomFichier(): string
    {
        return $this->origine ? basename($this->origine) : (string) $this->getFirstMedia('image')?->file_name;
    }

    /**
     * Éléments qui peuvent citer une image : pages (HTML et CSS, en ligne et brouillons), actualités, fiches produits, agences
     * (image mise en avant, texte et CSS de l'éditeur), corbeille comprise. Chacun : [nom affiché, textes, image_id].
     *
     * @return list<array{0: string, 1: list<string>, 2: ?int}>
     */
    private static function elementsCitants(): array
    {
        $textes = fn ($m, array $champs) => collect($champs)->flatMap(fn ($c) => array_values($m->getTranslations($c)))->map(fn ($t) => (string) $t)->all();
        $corbeille = fn ($m) => $m->trashed() ? ' (corbeille)' : '';

        return [
            ...PageSite::withTrashed()->get()->map(fn (PageSite $p) => [(string) $p->titre.$corbeille($p), $textes($p, ['html', 'brouillon_html', 'css', 'brouillon_css']), null]),
            ...Article::withTrashed()->get()->map(fn (Article $a) => ['Actualité : '.$a->titre.$corbeille($a), $textes($a, ['contenu', 'brouillon_html', 'css', 'brouillon_css']), $a->image_id]),
            ...Produit::withTrashed()->get()->map(fn (Produit $p) => ['Fiche : '.$p->nom.$corbeille($p), $textes($p, ['contenu', 'brouillon_html', 'css', 'brouillon_css']), $p->image_id]),
            ...Agence::whereNotNull('image_id')->get()->map(fn (Agence $a) => ['Agence : '.$a->nom, [], $a->image_id]),
        ];
    }

    private function estCiteePar(array $element): bool
    {
        [, $textes, $imageId] = $element;
        $chemins = $this->chemins();

        return $imageId === $this->id
            || collect($textes)->contains(fn ($t) => collect($chemins)->contains(fn ($c) => str_contains($t, $c)));
    }

    /** Identifiants des images utilisées (pages, actualités, fiches ; en ligne, brouillon ou corbeille). */
    public static function idsUtilisees(): array
    {
        $elements = self::elementsCitants();

        return self::with('media')->get()
            ->filter(fn (ImageSite $i) => collect($elements)->contains(fn ($e) => $i->estCiteePar($e)))
            ->pluck('id')->values()->all();
    }

    /** Noms des pages, actualités et fiches qui utilisent cette image. */
    public function pagesUtilisatrices(): array
    {
        return collect(self::elementsCitants())->filter(fn ($e) => $this->estCiteePar($e))->map(fn ($e) => $e[0])->values()->all();
    }

    /** Élément de la bibliothèque d'images de l'éditeur. */
    public function pourEditeur(string $langue = 'fr'): ?array
    {
        $adresse = $this->adresse();
        if (! $adresse) {
            return null;
        }
        $description = (string) $this->getTranslation('description', $langue);

        return ['id' => $this->id, 'src' => $adresse, 'name' => $description !== '' ? $description : $this->nomFichier(), 'alt' => $description];
    }

    /** Choix d'une image dans un écran (image mise en avant d'une actualité, photo d'une fiche) : id => nom. */
    public static function options(): array
    {
        return self::with('media')->orderByRaw('origine is not null')->latest()->get()
            ->mapWithKeys(fn (ImageSite $i) => [$i->id => $i->nomFichier().(filled($i->description) ? ' — '.$i->description : '')])->all();
    }

    /** Bibliothèque de l'éditeur : images déposées d'abord (plus récentes), puis photos d'origine, pictogrammes en dernier (la première sert de photo d'exemple aux blocs). */
    public static function bibliothequeEditeur(string $langue): array
    {
        return self::with('media')->orderByRaw('origine is not null')->orderByRaw("coalesce(origine, '') like 'images/pictos/%'")->latest()->get()
            ->map(fn (ImageSite $i) => $i->pourEditeur($langue))->filter()->values()->all();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
