<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/**
 * Document à télécharger (écran Documents du back office ; page /documents). Le PDF est sur le disque privé « local »
 * (storage/app/private/documents) et n'est servi que par /documents/{slug}/telecharger, qui compte les téléchargements.
 */
#[Fillable(['slug', 'categorie', 'titre', 'description', 'icone', 'fichier', 'nom_fichier', 'taille', 'publie', 'ordre'])]
class Document extends Model
{
    use HasTranslations, LogsActivity;

    public const DISQUE = 'local';

    public array $translatable = ['categorie', 'titre', 'description'];

    protected function casts(): array
    {
        return ['publie' => 'boolean', 'ordre' => 'integer', 'taille' => 'integer', 'telechargements' => 'integer'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        // Le compteur de téléchargements n'est pas journalisé (il n'est pas dans $fillable)
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected static function booted(): void
    {
        // Taille du fichier tenue à jour ; ancien fichier supprimé quand il est remplacé ou que le document est supprimé
        static::saving(function (Document $document) {
            if ($document->isDirty('fichier')) {
                $document->taille = $document->fichierPresent() ? Storage::disk(self::DISQUE)->size($document->fichier) : null;
                $ancien = $document->getOriginal('fichier');
                if ($ancien && $ancien !== $document->fichier) {
                    Storage::disk(self::DISQUE)->delete($ancien);
                }
            }
        });
        static::deleted(fn (Document $document) => $document->fichier && Storage::disk(self::DISQUE)->delete($document->fichier));
    }

    public function scopePublies(Builder $requete): Builder
    {
        return $requete->where('publie', true)->orderBy('ordre')->orderBy('id');
    }

    public function fichierPresent(): bool
    {
        return filled($this->fichier) && Storage::disk(self::DISQUE)->exists($this->fichier);
    }

    public function url(): string
    {
        return url('/documents/'.$this->slug.'/telecharger');
    }

    /** « 921 Ko », « 1,2 Mo ». */
    public function tailleLisible(): string
    {
        $octets = (int) $this->taille;

        return $octets >= 1048576
            ? number_format($octets / 1048576, 1, ',', ' ').' Mo'
            : max(1, (int) round($octets / 1024)).' Ko';
    }
}
