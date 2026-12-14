<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Question posée à l'assistant du site (bulle en bas à droite des pages), enregistrée sans donnée personnelle :
 * App\Support\Assistant::anonymiser() retire e-mails et numéros ; ni adresse IP, ni nom. faq_question_id = réponse
 * proposée (vide : aucune réponse trouvée) ; utile = avis du visiteur (« Oui » / « Non ») ; traitee = vue par l'équipe.
 * Conservée 12 mois (model:prune chaque nuit ; durée citée dans la politique de confidentialité).
 */
#[Fillable(['jeton', 'question', 'langue', 'faq_question_id', 'score', 'page', 'utile', 'traitee'])]
class QuestionAssistant extends Model
{
    use MassPrunable;

    public const MOIS_CONSERVATION = 12;

    protected $table = 'assistant_questions';

    protected function casts(): array
    {
        return ['utile' => 'boolean', 'traitee' => 'boolean', 'score' => 'integer'];
    }

    public function questionFaq(): BelongsTo
    {
        return $this->belongsTo(QuestionFaq::class, 'faq_question_id');
    }

    /** À regarder par l'équipe : sans réponse, ou réponse jugée « pas utile », et pas encore traitée. */
    public function scopeATraiter(Builder $query): Builder
    {
        return $query->where('traitee', false)
            ->where(fn (Builder $q) => $q->whereNull('faq_question_id')->orWhere('utile', false));
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subMonths(self::MOIS_CONSERVATION));
    }
}
