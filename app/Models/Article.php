<?php

namespace App\Models;

use App\Models\Concerns\ContenuEditeur;
use App\Support\HtmlSur;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/**
 * Actualité (écran Actualités du back office ; pages /actualites et /actualites/{slug}). Texte écrit dans l'éditeur
 * visuel (brouillon, publication, historique : ContenuEditeur), image mise en avant de la médiathèque, corbeille.
 */
#[Fillable(['slug', 'categorie', 'titre', 'resume', 'chapo', 'contenu', 'image', 'image_id', 'image_alt', 'a_la_une', 'publie', 'publie_le', 'user_id'])]
class Article extends Model
{
    use ContenuEditeur, HasTranslations, LogsActivity;

    public array $translatable = ['titre', 'resume', 'chapo', 'contenu', 'image_alt', 'css', 'brouillon_html', 'brouillon_css', 'brouillon_projet'];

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
        // Texte de l'article : suivi par l'historique des versions, pas par le journal
        return LogOptions::defaults()->logFillable()->logExcept(['contenu'])->logOnlyDirty()->dontSubmitEmptyLogs();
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
        return isset(self::CATEGORIES[$this->categorie]) ? __(self::CATEGORIES[$this->categorie]) : $this->categorie;
    }

    public function dateLongue(): string
    {
        return Carbon::parse($this->publie_le)->locale(app()->getLocale())->translatedFormat('j F Y');
    }

    public function contenuSur(): string
    {
        return HtmlSur::nettoyer($this->contenu);
    }
}
