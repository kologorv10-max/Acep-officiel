<?php

namespace App\Models;

use App\Enums\TypeGrille;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Version datée d'une grille de simulateur (étape 6a). Crédit : `parametres.taux_mensuel` (% par mois) ; épargne :
 * `parametres.formules` = [{cle, nom, taux (% par an), jusqua, mode unique|periodique, duree_fixe, duree_min, duree_max (mois)}].
 * Grille appliquée : la plus récente dont la date d'effet est passée (`enVigueur()`), ce qui permet de préparer un
 * changement de taux à l'avance. « Officielle » = validée par ACEP ; sinon le site la présente comme un exemple.
 */
#[Fillable(['type', 'date_effet', 'officielle', 'parametres', 'note'])]
class GrilleSimulateur extends Model
{
    use LogsActivity;

    protected $table = 'grilles_simulateur';

    protected function casts(): array
    {
        return ['type' => TypeGrille::class, 'date_effet' => 'date', 'officielle' => 'boolean', 'parametres' => 'array'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public static function enVigueur(TypeGrille $type): ?self
    {
        return static::query()->where('type', $type)->whereDate('date_effet', '<=', today())
            ->orderByDesc('date_effet')->orderByDesc('id')->first();
    }

    public function scopeDuType(Builder $requete, TypeGrille $type): Builder
    {
        return $requete->where('type', $type);
    }

    /** En vigueur, À venir ou Remplacée. */
    public function etat(): string
    {
        if ($this->date_effet->isFuture()) {
            return 'À venir';
        }

        return static::enVigueur($this->type)?->is($this) ? 'En vigueur' : 'Remplacée';
    }

    /** Valeurs de départ (database/data/grilles.json), servies tant qu'aucune grille n'est en base. */
    public static function depart(TypeGrille $type): array
    {
        static $donnees;
        $donnees ??= json_decode(file_get_contents(database_path('data/grilles.json')), true);

        return $donnees[$type->value];
    }
}
