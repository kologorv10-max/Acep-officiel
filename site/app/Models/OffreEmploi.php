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

/**
 * Offre d'emploi (écran Recrutement › Offres d'emploi ; page /recrutements et bloc « Nos recrutements » de
 * Qui sommes-nous). Ouverte tant qu'elle n'est pas clôturée et que sa date limite n'est pas passée (close le lendemain).
 * Page détaillée /recrutements/{slug} seulement si la description est remplie.
 */
#[Fillable(['slug', 'titre', 'profil', 'description', 'nombre_postes', 'type_contrat', 'lieu', 'publie_le', 'date_limite', 'cloturee', 'publie'])]
class OffreEmploi extends Model
{
    use HasTranslations, LogsActivity;

    protected $table = 'offres_emploi';

    public array $translatable = ['titre', 'profil', 'description', 'lieu'];

    public const CONTRATS = ['cdi' => 'CDI', 'cdd' => 'CDD', 'stage' => 'Stage', 'consultance' => 'Consultance'];

    /** Recrutements clôturés montrés sous les offres ouvertes. */
    public const ANCIENS_AFFICHES = 5;

    protected function casts(): array
    {
        return ['publie_le' => 'date', 'date_limite' => 'date', 'cloturee' => 'boolean', 'publie' => 'boolean', 'nombre_postes' => 'integer'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function scopePubliees(Builder $requete): Builder
    {
        return $requete->where('publie', true)->where('publie_le', '<=', today())
            ->orderByDesc('publie_le')->orderByDesc('id');
    }

    public function scopeOuvertes(Builder $requete): Builder
    {
        return $requete->publiees()->where('cloturee', false)
            ->where(fn (Builder $q) => $q->whereNull('date_limite')->orWhere('date_limite', '>=', today()));
    }

    public function scopeFermees(Builder $requete): Builder
    {
        return $requete->publiees()
            ->where(fn (Builder $q) => $q->where('cloturee', true)->orWhere('date_limite', '<', today()));
    }

    public function estOuverte(): bool
    {
        return ! $this->cloturee && ($this->date_limite === null || $this->date_limite->gte(today()));
    }

    public function aUnePage(): bool
    {
        return filled(strip_tags((string) $this->description));
    }

    public function url(): string
    {
        return url('/recrutements/'.$this->slug);
    }

    public function postes(): string
    {
        return $this->nombre_postes.' '.($this->nombre_postes > 1 ? 'postes' : 'poste');
    }

    public function libelleContrat(): ?string
    {
        return self::CONTRATS[$this->type_contrat] ?? null;
    }

    public static function dateLongue(?Carbon $date): string
    {
        return $date ? $date->locale('fr')->translatedFormat('j F Y') : '';
    }

    public function descriptionSure(): string
    {
        return HtmlSur::nettoyer($this->description);
    }
}
