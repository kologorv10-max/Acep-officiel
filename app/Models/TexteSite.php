<?php

namespace App\Models;

use App\Support\TextesSite;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Texte fixe du site modifié au back office (Apparence › Textes du site) : clé = texte français d'origine du code,
 * fr / en = textes affichés à la place (vide : texte d'origine). Voir App\Support\TextesSite.
 */
#[Fillable(['cle', 'fr', 'en'])]
class TexteSite extends Model
{
    use LogsActivity;

    protected $table = 'textes_site';

    protected static function booted(): void
    {
        static::saving(fn (self $texte) => $texte->empreinte = sha1($texte->cle));
        // Textes gardés en cache : vidé à chaque modification
        static::saved(fn () => TextesSite::oublier());
        static::deleted(fn () => TextesSite::oublier());
    }

    public static function pourCle(string $cle): self
    {
        return self::firstOrNew(['empreinte' => sha1($cle)], ['cle' => $cle]);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['cle', 'fr', 'en'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
