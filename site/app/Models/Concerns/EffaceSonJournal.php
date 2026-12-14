<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\Models\Activity;

/**
 * Données personnelles : à la suppression d'un dossier (purge de fin de conservation, effacement demandé
 * par la personne), ses entrées du journal d'activité sont supprimées aussi, car elles reprennent les
 * champs du dossier. Y compris l'entrée « deleted » que LogsActivity vient d'écrire.
 */
trait EffaceSonJournal
{
    public static function bootEffaceSonJournal(): void
    {
        static::deleted(function ($modele) {
            Activity::where('subject_type', $modele->getMorphClass())->where('subject_id', $modele->getKey())->delete();
        });
    }
}
