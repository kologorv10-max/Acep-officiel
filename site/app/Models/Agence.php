<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/** Agence du réseau (écran Agences du back office ; liste et carte du site). */
#[Fillable(['slug', 'nom', 'ville', 'quartier', 'telephone', 'lat', 'lng', 'gps_verifie', 'est_siege', 'publie', 'ordre'])]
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

    public function scopePubliees(Builder $requete): Builder
    {
        return $requete->where('publie', true)->orderBy('ordre')->orderBy('id');
    }

    /** Données lues par le script de la carte et de la liste (window.ACEP_DATA.agences). */
    public function pourScript(): array
    {
        return [
            'id' => $this->slug, 'nom' => $this->nom, 'ville' => $this->ville, 'siege' => $this->est_siege,
            'adresse' => $this->quartier, 'lat' => $this->lat, 'lng' => $this->lng,
            'telephone' => $this->telephone, 'gps_verifie' => $this->gps_verifie,
        ];
    }
}
