<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Health\Enums\Status;
use Spatie\Health\ResultStores\ResultStore;
use Throwable;

/**
 * État public du site pour la sonde de disponibilité externe (EX 4.13.1) : 200 « ok » ou 503 « degrade ».
 * Aucun détail n'est exposé (le détail est dans Administration › Surveillance).
 * 503 si la base ou le cache ne répondent pas, si un contrôle est en échec, ou si les contrôles
 * n'ont pas tourné depuis RETARD_MAX minutes (planificateur arrêté).
 */
class SanteController extends Controller
{
    public const RETARD_MAX = 15;

    public function __invoke(ResultStore $resultats): JsonResponse
    {
        try {
            DB::select('select 1');
            Cache::put('sante.sonde', now()->timestamp, 60);
            $direct = Cache::get('sante.sonde') !== null;
        } catch (Throwable) {
            $direct = false;
        }

        $derniers = $direct ? $resultats->latestResults() : null;
        $echec = $derniers?->containsCheckWithStatus([Status::failed(), Status::crashed()]) ?? false;
        $perime = ! $derniers || $derniers->finishedAt < now()->subMinutes(self::RETARD_MAX);

        $ok = $direct && ! $echec && (! $perime || ! app()->isProduction());

        return response()->json([
            'statut' => $ok ? 'ok' : 'degrade',
            'controles_le' => $derniers?->finishedAt->format(DATE_ATOM),
        ], $ok ? 200 : 503)->header('Cache-Control', 'no-store');
    }
}
