<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Accusé de réception envoyé au déposant (dossier ou candidature), s'il a donné son adresse e-mail. */
class AccuseReception extends Notification
{
    /** @param  list<string>  $lignes */
    public function __construct(public string $sujet, public string $nom, public array $lignes) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->subject($this->sujet)->greeting('Bonjour '.$this->nom.',');
        foreach ($this->lignes as $ligne) {
            $message->line($ligne);
        }

        return $message->salutation('L’équipe d’ACEP Burkina');
    }
}
