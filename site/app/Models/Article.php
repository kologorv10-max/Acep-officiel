<?php

namespace App\Models;

use App\Support\HtmlSur;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/** Actualité (écran Actualités du back office ; pages /actualites et /actualites/{slug}). */
#[Fillable(['slug', 'categorie', 'titre', 'resume', 'chapo', 'contenu', 'image', 'image_alt', 'a_la_une', 'publie', 'publie_le'])]
class Article extends Model
{
    use HasTranslations, LogsActivity;

    public array $translatable = ['titre', 'resume', 'chapo', 'contenu', 'image_alt'];

    /** Catégories : clé = valeur data-tags du filtre de la page /actualites. */
    public const CATEGORIES = [
        'engagement' => 'Engagement',
        'produits-et-services' => 'Produits & services',
        'vie-de-linstitution' => 'Vie de l’institution',
    ];

    public const PAR_PAGE = 12;

    protected function casts(): array
    {
        return ['a_la_une' => 'boolean', 'publie' => 'boolean', 'publie_le' => 'datetime'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    /** Visibles : publiées et date de publication passée, les plus récentes d'abord. */
    public function scopeVisibles(Builder $requete): Builder
    {
        return $requete->where('publie', true)->where('publie_le', '<=', now())
            ->orderByDesc('publie_le')->orderByDesc('id');
    }

    public function estVisible(): bool
    {
        return $this->publie && $this->publie_le?->lte(now());
    }

    public function estProgrammee(): bool
    {
        return $this->publie && $this->publie_le?->isFuture();
    }

    public function url(): string
    {
        return url('/actualites/'.$this->slug);
    }

    public function libelleCategorie(): string
    {
        return self::CATEGORIES[$this->categorie] ?? $this->categorie;
    }

    public function dateLongue(): string
    {
        return Carbon::parse($this->publie_le)->locale('fr')->translatedFormat('j F Y');
    }

    public function contenuSur(): string
    {
        return HtmlSur::nettoyer($this->contenu);
    }
}
