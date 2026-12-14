<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/** Question fréquente (écran FAQ du back office ; page /faq, bloc de l'accueil, assistant du site). */
#[Fillable(['theme', 'icone', 'question', 'reponse', 'accueil', 'publie', 'ordre'])]
class QuestionFaq extends Model
{
    use HasTranslations, LogsActivity;

    protected $table = 'faq_questions';

    public array $translatable = ['question', 'reponse'];

    /** Thèmes : filtres de la page /faq (clé = valeur data-tags du script). */
    public const THEMES = [
        'acep' => 'ACEP Burkina',
        'credit' => 'Crédit',
        'epargne' => 'Épargne et compte',
        'services' => 'Services',
        'agences' => 'Agences',
        'demandes' => 'Demandes et réclamations',
    ];

    protected function casts(): array
    {
        return ['accueil' => 'boolean', 'publie' => 'boolean', 'ordre' => 'integer'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function scopePubliees(Builder $requete): Builder
    {
        return $requete->where('publie', true)->orderBy('ordre')->orderBy('id');
    }
}
