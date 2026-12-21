<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Adresse e-mail d'un compte du back office changée : l'ancienne adresse est prévenue (compte détourné ?). */
class AdresseCompteModifiee extends Notification
{
    public function __construct(public string $nom) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('L’adresse de votre compte ACEP Burkina a été changée')
            ->greeting('Bonjour '.$this->nom.',')
            ->line('L’adresse e-mail de votre compte du back office du site d’ACEP Burkina vient d’être remplacée. Cette adresse-ci ne permet plus de se connecter.')
            ->line('Si vous n’avez pas demandé ce changement, prévenez tout de suite l’équipe technique d’ACEP Burkina.')
            ->salutation('L’équipe d’ACEP Burkina');
    }
}
