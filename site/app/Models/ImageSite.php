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
        $this->addMediaCollection('image')->singleFile()->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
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

    /** HTML et CSS des pages (en ligne et brouillons), mis bout à bout. */
    private static function textesDesPages(): string
    {
        return PageSite::withTrashed()->get(['id', 'html', 'brouillon_html', 'css', 'brouillon_css'])
            ->flatMap(fn (PageSite $p) => [
                ...array_values($p->getTranslations('html')), ...array_values($p->getTranslations('brouillon_html')),
                ...array_values($p->getTranslations('css')), ...array_values($p->getTranslations('brouillon_css')),
            ])->implode("\n");
    }

    /** Identifiants des images placées dans une page (en ligne, brouillon ou corbeille). */
    public static function idsUtilisees(): array
    {
        $textes = self::textesDesPages();

        return self::with('media')->get()
            ->filter(fn (ImageSite $i) => collect($i->chemins())->contains(fn ($c) => str_contains($textes, $c)))
            ->pluck('id')->values()->all();
    }

    /** Noms des pages qui utilisent cette image. */
    public function pagesUtilisatrices(): array
    {
        $chemins = $this->chemins();
        if ($chemins === []) {
            return [];
        }

        return PageSite::withTrashed()->get()
            ->filter(fn (PageSite $p) => collect([
                ...array_values($p->getTranslations('html')), ...array_values($p->getTranslations('brouillon_html')),
                ...array_values($p->getTranslations('css')), ...array_values($p->getTranslations('brouillon_css')),
            ])->contains(fn ($t) => collect($chemins)->contains(fn ($c) => str_contains((string) $t, $c))))
            ->map(fn (PageSite $p) => (string) $p->titre.($p->trashed() ? ' (corbeille)' : ''))
            ->values()->all();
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

    /** Bibliothèque de l'éditeur : images déposées d'abord (plus récentes), puis photos d'origine. */
    public static function bibliothequeEditeur(string $langue): array
    {
        return self::with('media')->orderByRaw('origine is not null')->latest()->get()
            ->map(fn (ImageSite $i) => $i->pourEditeur($langue))->filter()->values()->all();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
