<?php

namespace App\Models;

use App\Enums\StatutCandidature;
use App\Models\Concerns\EffaceSonJournal;
use App\Support\Numerotation;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Candidature déposée en ligne (formulaire « Postuler en ligne ») : offre ouverte ou candidature spontanée, CV
 * obligatoire et lettre facultative sur le disque privé. Numéro CAND-2026-000001. Supprimée 24 mois après le dépôt.
 */
#[Fillable([
    'statut', 'offre_emploi_id', 'prenom', 'nom', 'email', 'telephone', 'ville', 'diplome', 'message', 'consentement_le',
    'responsable_id', 'note_interne',
])]
class Candidature extends Model implements HasMedia
{
    // EffaceSonJournal après LogsActivity : son écouteur « deleted » doit passer après l'écriture de l'entrée « deleted »
    use InteractsWithMedia, LogsActivity, EffaceSonJournal, Notifiable, Prunable;

    public const EXTENSIONS = ['pdf', 'doc', 'docx'];

    public const CONSERVATION_MOIS = 24;

    protected function casts(): array
    {
        return ['statut' => StatutCandidature::class, 'consentement_le' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (Candidature $candidature) {
            $candidature->numero ??= Numerotation::suivant('CAND');
            $candidature->statut ??= StatutCandidature::Recue;
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['statut', 'responsable_id', 'note_interne'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cv')->useDisk('local')->singleFile();
        $this->addMediaCollection('lettre')->useDisk('local')->singleFile();
    }

    public function offre(): BelongsTo
    {
        return $this->belongsTo(OffreEmploi::class, 'offre_emploi_id');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function routeNotificationForMail(): string
    {
        return $this->email;
    }

    public function nomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom);
    }

    public function poste(): string
    {
        return $this->offre?->titre ?? 'Candidature spontanée';
    }

    /** Note interne datée et signée, ajoutée au-dessus des précédentes. */
    public function noter(string $note, ?User $auteur): void
    {
        $entree = now()->format('d/m/Y H:i').' · '.($auteur?->name ?? 'site')."\n".trim($note);
        $this->update(['note_interne' => trim($entree."\n\n".$this->note_interne)]);
    }

    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subMonths(self::CONSERVATION_MOIS));
    }
}
