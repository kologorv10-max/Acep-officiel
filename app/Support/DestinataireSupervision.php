<?php

namespace App\Support;

use App\Settings\ParametresSite;
use Spatie\Health\Notifications\Notifiable;

/**
 * Destinataire des alertes de supervision (spatie/laravel-health) : l'adresse « Équipe technique »
 * des Paramètres du site, modifiable sans toucher au fichier .env.
 */
class DestinataireSupervision extends Notifiable
{
    public function routeNotificationForMail(): string|array
    {
        return app(ParametresSite::class)->email_technique;
    }
}
