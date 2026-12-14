<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Invitation d'un nouveau compte du back office : lien pour choisir son mot de passe
 * (lien de réinitialisation de Filament, même durée de validité, config/auth.php).
 */
class InvitationBackOffice extends Notification
{
    public function __construct(public string $url, public string $roles) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Votre accès au back office du site ACEP Burkina')
            ->greeting("Bonjour {$notifiable->name},")
            ->line("Un compte a été créé pour vous sur le back office du site d’ACEP Burkina ({$this->roles}).")
            ->line("Identifiant : {$notifiable->email}")
            ->action('Choisir mon mot de passe', $this->url)
            ->line("Ce lien est valable {$minutes} minutes. Passé ce délai, utilisez « Mot de passe oublié » sur la page de connexion.")
            ->line('Si vous n’attendiez pas ce message, ignorez-le et prévenez l’équipe technique.')
            ->salutation('L’équipe du site ACEP Burkina');
    }
}
