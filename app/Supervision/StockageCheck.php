<?php

namespace App\Supervision;

use Illuminate\Support\Facades\Storage;
use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;
use Throwable;

/**
 * Écriture possible sur les disques des pièces jointes (privé « local ») et des médias publics (« public »).
 */
class StockageCheck extends Check
{
    protected ?string $label = 'Stockage des fichiers';

    public function run(): Result
    {
        $enEchec = [];
        foreach (['local', 'public'] as $disque) {
            try {
                $fichier = '.supervision-'.uniqid();
                Storage::disk($disque)->put($fichier, 'ok');
                Storage::disk($disque)->delete($fichier);
            } catch (Throwable) {
                $enEchec[] = $disque;
            }
        }

        return $enEchec
            ? Result::make()->shortSummary('Écriture impossible')->failed('Écriture impossible sur le disque : '.implode(', ', $enEchec).'.')
            : Result::make()->shortSummary('OK')->ok();
    }
}
