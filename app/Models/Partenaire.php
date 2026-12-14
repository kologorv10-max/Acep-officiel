<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Partenaire d'ACEP Burkina (écran Contenus › Partenaires ; bloc de données « Partenaires » : bandeau de l'accueil,
 * cartes de Qui sommes-nous). Nom propre, non traduit ; il sert de texte alternatif au logo.
 *
 * Logo : fichier d'origine du site (« images/partenaires/… » sous public/) ou logo déposé dans l'écran
 * (« partenaires/… » du disque public). Un logo déposé remplacé ou dont le partenaire est supprimé est effacé.
 */
#[Fillable(['nom', 'lien', 'logo', 'accueil', 'publie', 'ordre'])]
class Partenaire extends Model
{
    use LogsActivity;

    public const DISQUE = 'public';

    public const DOSSIER = 'partenaires';

    protected $table = 'partenaires';

    protected function casts(): array
    {
        return ['accueil' => 'boolean', 'publie' => 'boolean', 'ordre' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updated(function (Partenaire $p) {
            if ($p->wasChanged('logo')) {
                self::effacerFichier($p->getOriginal('logo'));
            }
        });
        static::deleted(fn (Partenaire $p) => self::effacerFichier($p->logo));
    }

    /** Un logo déposé dans l'écran (jamais un fichier d'origine du site). */
    private static function effacerFichier(?string $chemin): void
    {
        if ($chemin && Str::startsWith($chemin, self::DOSSIER.'/')) {
            Storage::disk(self::DISQUE)->delete($chemin);
        }
    }

    public function adresseLogo(): ?string
    {
        if (blank($this->logo)) {
            return null;
        }

        return Str::startsWith($this->logo, 'images/') ? asset($this->logo) : Storage::disk(self::DISQUE)->url($this->logo);
    }

    /** Lien vers le site du partenaire : https:// seulement (sinon aucun lien). */
    public function adresseLien(): ?string
    {
        return $this->lien && preg_match('#^https://[^\s"<>]+$#i', $this->lien) ? $this->lien : null;
    }

    public function scopePublies(Builder $query): Builder
    {
        return $query->where('publie', true)->orderBy('ordre')->orderBy('id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
