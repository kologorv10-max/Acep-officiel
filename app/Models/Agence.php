<?php

namespace App\Models;

use App\Settings\ParametresSite;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/** Agence du réseau (écran Agences du back office ; liste et carte du site). */
#[Fillable(['slug', 'nom', 'ville', 'quartier', 'telephone', 'lat', 'lng', 'gps_verifie', 'est_siege', 'publie', 'ordre', 'image_id'])]
class Agence extends Model
{
    use HasTranslations, LogsActivity;

    public array $translatable = ['nom', 'quartier'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float', 'gps_verifie' => 'boolean', 'est_siege' => 'boolean', 'publie' => 'boolean', 'ordre' => 'integer'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    /** Photo de l'agence, choisie dans la médiathèque (facultative). */
    public function imageSite(): BelongsTo
    {
        return $this->belongsTo(ImageSite::class, 'image_id');
    }

    /** Photo de départ (database/data/agences.json, clé « photo » : fichier de public/images) reliée à l'agence par la médiathèque. */
    public static function lierPhotoDeDepart(self $agence, string $fichier): void
    {
        if (! is_file(public_path('images/'.$fichier))) {
            return;
        }
        $image = ImageSite::firstOrNew(['origine' => 'images/'.$fichier]);
        if (! $image->exists) {
            $image->setTranslation('description', 'fr', 'Façade du siège d’ACEP Burkina à Zaca, Ouagadougou');
            $image->save();
        }
        $agence->image_id = $image->id;
        $agence->saveQuietly();
    }

    /** Adresse de la photo de l'agence, ou null : la fiche de l'accueil s'affiche alors sans image. */
    public function photo(): ?string
    {
        return $this->image_id ? $this->imageSite?->adresse() : null;
    }

    public function scopePubliees(Builder $requete): Builder
    {
        return $requete->where('publie', true)->orderBy('ordre')->orderBy('id');
    }

    /**
     * Données structurées schema.org (étape 6b) : une fiche FinancialService par agence, pour le référencement local.
     * Position GPS seulement si elle est vérifiée ; téléphone de l'agence, sinon celui du réseau.
     */
    public function jsonLd(ParametresSite $parametres): array
    {
        return array_filter([
            '@type' => 'FinancialService',
            '@id' => url('/agences').'#'.$this->slug,
            'name' => 'ACEP Burkina — Agence '.$this->nomCourt().($this->est_siege ? ' (siège)' : ''),
            'url' => url('/agences'),
            'telephone' => $this->telephone ?: $parametres->telephone,
            'address' => array_filter([
                '@type' => 'PostalAddress', 'streetAddress' => $this->quartier ?: null, 'addressLocality' => $this->ville, 'addressCountry' => 'BF',
            ]),
            'geo' => $this->gps_verifie ? ['@type' => 'GeoCoordinates', 'latitude' => $this->lat, 'longitude' => $this->lng] : null,
            'openingHours' => $parametres->horairesSchemaListe() ?: null,
            'parentOrganization' => ['@type' => 'Organization', 'name' => 'ACEP Burkina', 'url' => url('/')],
        ]);
    }

    /**
     * Bloc JSON-LD de toutes les agences publiées (bloc « Carte des agences »). Construit ici et non dans la vue : des clés
     * « @context » / « @type » écrites dans un gabarit Blade risquent d'être lues comme des directives.
     *
     * @param  iterable<Agence>  $agences
     */
    public static function jsonLdReseau(iterable $agences, ParametresSite $parametres): string
    {
        return json_encode([
            '@context' => 'https://schema.org',
            '@graph' => collect($agences)->map(fn (Agence $agence) => $agence->jsonLd($parametres))->values()->all(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    }

    /**
     * Nom sans la mention « (siège) » que porte le nom officiel du siège (« Zaca (siège) ») : la mention est ajoutée à
     * part par l'affichage (pastille « Siège », « (siège) »), sinon elle serait répétée.
     */
    public function nomCourt(): string
    {
        return trim(preg_replace('/\s*\((siège|siege|head office)\)\s*$/iu', '', (string) $this->nom)) ?: (string) $this->nom;
    }

    /** Données lues par le script de la carte et de la liste (window.ACEP_DATA.agences). */
    public function pourScript(): array
    {
        return [
            'id' => $this->slug, 'nom' => $this->nomCourt(), 'ville' => $this->ville, 'siege' => $this->est_siege,
            'adresse' => $this->quartier, 'lat' => $this->lat, 'lng' => $this->lng,
            'telephone' => $this->telephone, 'gps_verifie' => $this->gps_verifie,
        ];
    }
}
