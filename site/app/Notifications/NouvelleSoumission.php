<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Alerte au service destinataire d'un formulaire. Les données personnelles restent dans le back office : l'e-mail ne
 * contient que le numéro, la nature du dossier, l'agence et le lien pour le traiter.
 */
class NouvelleSoumission extends Notification
{
    /** @param  list<string>  $lignes */
    public function __construct(public string $sujet, public array $lignes, public string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->subject($this->sujet)->greeting('Bonjour,');
        foreach ($this->lignes as $ligne) {
            $message->line($ligne);
        }

        return $message->action('Ouvrir dans le back office', $this->url)->salutation('Site ACEP Burkina');
    }
}
