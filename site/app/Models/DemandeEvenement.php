<?php

namespace App\Models;

use App\Enums\StatutDemande;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Étape de l'historique d'un dossier : changement de statut et/ou commentaire, visible du client ou interne. */
#[Fillable(['statut', 'commentaire', 'visible_client', 'user_id'])]
class DemandeEvenement extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'demandes_evenements';

    protected function casts(): array
    {
        return ['statut' => StatutDemande::class, 'visible_client' => 'boolean'];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
