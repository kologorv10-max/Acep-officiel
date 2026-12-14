<?php

namespace App\Supervision;

use App\Support\Sauvegardes;
use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;
use Throwable;

/**
 * Sauvegardes (§5.9) : une sauvegarde de moins de 26 heures, et un test de restauration réussi
 * il y a moins de 8 jours (php artisan sauvegarde:tester, chaque semaine).
 */
class SauvegardesCheck extends Check
{
    protected ?string $label = 'Sauvegardes';

    public function run(): Result
    {
        try {
            $derniere = Sauvegardes::destination()->newestBackup();
        } catch (Throwable $e) {
            return Result::make()->shortSummary('Inaccessibles')->failed('Disque de sauvegarde inaccessible : '.$e->getMessage());
        }
        if (! $derniere || $derniere->date()->lt(now()->subHours(26))) {
            return Result::make()->shortSummary('En retard')->failed($derniere
                ? 'Dernière sauvegarde le '.$derniere->date()->format('d/m/Y H:i').' : plus de 26 heures.'
                : 'Aucune sauvegarde.');
        }

        $resultat = Result::make()->shortSummary('Dernière : '.$derniere->date()->format('d/m H:i'));
        $test = Sauvegardes::dernierTest();

        return match (true) {
            $test && ! $test['ok'] => $resultat->failed('Le dernier test de restauration a échoué ('.$test['le']->format('d/m/Y').') : '.$test['detail']),
            ! $test || $test['le']->lt(now()->subDays(8)) => $resultat->warning('Aucun test de restauration réussi depuis 8 jours : lancer php artisan sauvegarde:tester.'),
            default => $resultat->ok(),
        };
    }
}
