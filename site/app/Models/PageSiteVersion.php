<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Version publiée d'une page du site, dans une langue (restaurable depuis l'éditeur, bouton « Historique »). */
#[Fillable(['langue', 'html', 'css', 'projet', 'user_id'])]
class PageSiteVersion extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'pages_site_versions';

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
}
