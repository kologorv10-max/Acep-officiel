<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Redirection d'une ancienne adresse (§5.3). Règle exacte (/notre-identite) ou préfixe (/produit/*,
 * /blog-*) ; la règle exacte l'emporte, puis le préfixe le plus long.
 * Appliquée par le middleware AppliquerRedirections, avant le routage.
 */
#[Fillable(['source', 'destination', 'code', 'actif', 'note'])]
class Redirection extends Model
{
    use LogsActivity;

    public const CODES = [301 => '301 – définitive', 302 => '302 – temporaire', 410 => '410 – supprimée'];

    private const CACHE = 'redirections.table';

    protected function casts(): array
    {
        return [
            'code' => 'integer',
            'actif' => 'boolean',
            'derniere_visite_le' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $r) {
            $r->source = self::normaliser($r->source, joker: true);
        });
        // La table est gardée en cache : elle est lue à chaque requête
        static::saved(fn () => Cache::forget(self::CACHE));
        static::deleted(fn () => Cache::forget(self::CACHE));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    /** « /Nos-Produits/Credits/ » → « /nos-produits/credits » (décodé, minuscules, sans barre finale ni requête). */
    public static function normaliser(string $chemin, bool $joker = false): string
    {
        $chemin = rawurldecode(parse_url($chemin, PHP_URL_PATH) ?? '/');
        $chemin = '/'.trim(Str::lower($chemin), '/');

        return $joker ? $chemin : rtrim($chemin, '*');
    }

    /** « /produit/* » ou « /blog-* » : tout chemin qui commence par ce qui précède l'étoile. */
    public function estJoker(): bool
    {
        return str_ends_with($this->source, '*');
    }

    /** Règles actives : [exactes => [source => id], prefixes => [prefixe => id]], préfixes du plus long au plus court. */
    public static function table(): array
    {
        return Cache::rememberForever(self::CACHE, function () {
            $exactes = [];
            $prefixes = [];
            foreach (static::where('actif', true)->get(['id', 'source']) as $r) {
                if ($r->estJoker()) {
                    $prefixes[substr($r->source, 0, -1)] = $r->id;
                } else {
                    $exactes[$r->source] = $r->id;
                }
            }
            uksort($prefixes, fn ($a, $b) => strlen($b) <=> strlen($a));

            return ['exactes' => $exactes, 'prefixes' => $prefixes];
        });
    }

    /** Règle applicable à un chemin, ou null. */
    public static function pour(string $chemin): ?self
    {
        $chemin = self::normaliser($chemin);
        $table = self::table();
        $id = $table['exactes'][$chemin] ?? null;
        if (! $id) {
            foreach ($table['prefixes'] as $prefixe => $idPrefixe) {
                if (str_starts_with($chemin.'/', $prefixe)) {
                    $id = $idPrefixe;
                    break;
                }
            }
        }

        return $id ? static::find($id) : null;
    }

    /** Adresse de destination complète (chemin du site → URL du domaine principal). */
    public function urlDestination(): string
    {
        return Str::startsWith($this->destination, ['http://', 'https://'])
            ? $this->destination
            : rtrim(config('app.url'), '/').'/'.ltrim($this->destination, '/');
    }

    /** Compte la visite sans toucher updated_at ni le journal d'activité. */
    public function compterVisite(): void
    {
        static::whereKey($this->id)->toBase()->update([
            'visites' => DB::raw('visites + 1'),
            'derniere_visite_le' => now(),
        ]);
    }
}
