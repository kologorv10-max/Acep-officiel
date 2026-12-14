<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Spatie\Backup\BackupDestination\BackupDestination;

/**
 * Accès aux sauvegardes (spatie/laravel-backup) pour l'écran Sauvegardes et la supervision,
 * et résultat du dernier test de restauration (php artisan sauvegarde:tester).
 */
class Sauvegardes
{
    private const DERNIER_TEST = 'sauvegardes.dernier-test';

    /** Premier disque de destination (BACKUP_DISQUES). */
    public static function destination(): BackupDestination
    {
        return BackupDestination::create(config('backup.backup.destination.disks')[0], config('backup.backup.name'));
    }

    public static function enregistrerTest(bool $ok, string $detail): void
    {
        Cache::forever(self::DERNIER_TEST, ['le' => now()->toIso8601String(), 'ok' => $ok, 'detail' => $detail]);
    }

    /** @return array{le: Carbon, ok: bool, detail: string}|null */
    public static function dernierTest(): ?array
    {
        $test = Cache::get(self::DERNIER_TEST);

        return $test ? [...$test, 'le' => Carbon::parse($test['le'])] : null;
    }
}
