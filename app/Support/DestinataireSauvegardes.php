<?php

namespace App\Support;

use App\Settings\ParametresSite;
use Spatie\Backup\Notifications\Notifiable;

/**
 * Destinataire des alertes de sauvegarde (spatie/laravel-backup) : « Alertes de supervision à »
 * des Paramètres du site, comme les alertes de supervision.
 */
class DestinataireSauvegardes extends Notifiable
{
    public function routeNotificationForMail(): string|array
    {
        return app(ParametresSite::class)->email_technique;
    }
}
