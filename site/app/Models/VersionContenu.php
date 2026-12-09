<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Version publiée d'une actualité ou d'une fiche produit, dans une langue (bouton « Historique » de l'éditeur). */
#[Fillable(['langue', 'html', 'css', 'projet', 'user_id'])]
class VersionContenu extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'versions_contenus';

    protected function casts(): array
    {
        return ['projet' => 'array'];
    }

    public function contenu(): MorphTo
    {
        return $this->morphTo();
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
