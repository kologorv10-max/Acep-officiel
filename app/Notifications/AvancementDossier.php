<?php

namespace App\Notifications;

use App\Models\Demande;
use App\Models\DemandeEvenement;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Nouvelle étape d'un dossier, visible du client : envoyée au déposant s'il a donné son adresse e-mail. */
class AvancementDossier extends Notification
{
    public function __construct(public Demande $demande, public DemandeEvenement $evenement) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject('Votre dossier '.$this->demande->numero.' : '.$this->demande->libelleStatutPublic())
            ->greeting('Bonjour '.$this->demande->nomComplet().',')
            ->line('Votre dossier '.$this->demande->numero.' ('.mb_strtolower($this->demande->type->getLabel()).') a avancé.')
            ->line('État : '.$this->demande->libelleStatutPublic().'.');

        if ($this->evenement->commentaire) {
            $message->line('Message de votre conseiller : '.$this->evenement->commentaire);
        }

        return $message
            ->action('Suivre mon dossier', url('/demande').'#suivi')
            ->salutation('L’équipe d’ACEP Burkina');
    }
}
