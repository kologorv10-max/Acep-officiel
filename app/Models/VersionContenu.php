<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Version d'une actualité ou d'une fiche produit, dans une langue (bouton « Historique » de l'éditeur) : « publication »
 * ou « brouillon » (point daté à chaque « Enregistrer » manuel), comme PageSiteVersion.
 */
#[Fillable(['langue', 'type', 'html', 'css', 'projet', 'champs', 'user_id'])]
class VersionContenu extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'versions_contenus';

    protected $attributes = ['type' => PageSiteVersion::PUBLICATION];

    protected function casts(): array
    {
        return ['projet' => 'array', 'champs' => 'array'];
    }

    public function contenu(): MorphTo
    {
        return $this->morphTo();
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function libelle(): string
    {
        return $this->created_at->translatedFormat('j F Y à H:i').' — '
            .($this->type === PageSiteVersion::BROUILLON ? 'Brouillon enregistré' : 'Publiée').' — '
            .($this->auteur?->name ?? 'auteur inconnu');
    }
}
