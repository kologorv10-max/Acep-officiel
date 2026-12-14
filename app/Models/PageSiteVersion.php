<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Version d'une page du site, dans une langue, restaurable depuis l'éditeur (bouton « Historique ») : « publication »
 * (chaque « Publier ») ou « brouillon » (point daté à chaque « Enregistrer » manuel, pas les enregistrements automatiques).
 */
#[Fillable(['langue', 'type', 'html', 'css', 'projet', 'user_id'])]
class PageSiteVersion extends Model
{
    public const UPDATED_AT = null;

    public const PUBLICATION = 'publication';

    public const BROUILLON = 'brouillon';

    protected $table = 'pages_site_versions';

    protected $attributes = ['type' => self::PUBLICATION];

    protected function casts(): array
    {
        return ['projet' => 'array'];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(PageSite::class, 'page_site_id');
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Libellé de l'historique : « 12 décembre 2026 à 10:42 — Publiée — Awa Ouédraogo ». */
    public function libelle(): string
    {
        return $this->created_at->translatedFormat('j F Y à H:i').' — '
            .($this->type === self::BROUILLON ? 'Brouillon enregistré' : 'Publiée').' — '
            .($this->auteur?->name ?? 'auteur inconnu');
    }
}
