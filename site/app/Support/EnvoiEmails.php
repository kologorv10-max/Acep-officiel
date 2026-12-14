<?php

namespace App\Support;

use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Envoi réel des e-mails (invitations au back office, accusés de réception, alertes des services, alertes de sauvegarde) :
 * état de la configuration (.env : MAIL_MAILER, MAIL_HOST…, MAIL_FROM_ADDRESS) et e-mail d'essai depuis
 * Réglages › Paramètres du site. Les identifiants du serveur d'envoi restent dans le .env, jamais en base.
 */
class EnvoiEmails
{
    /** Pilotes qui n'envoient rien (journal du serveur, mémoire des tests). */
    private const SANS_ENVOI = ['log', 'array'];

    /** @return list<string> ce qui empêche l'envoi réel (vide = prêt) */
    public static function problemes(): array
    {
        $problemes = [];
        $pilote = (string) config('mail.default');
        if (in_array($pilote, self::SANS_ENVOI, true)) {
            $problemes[] = "les e-mails sont écrits dans le journal du serveur, pas envoyés (MAIL_MAILER={$pilote})";
        }
        $expediteur = (string) config('mail.from.address');
        if ($expediteur === '' || str_ends_with($expediteur, '@example.com')) {
            $problemes[] = 'adresse d’expéditeur non configurée (MAIL_FROM_ADDRESS)';
        }

        return $problemes;
    }

    public static function pret(): bool
    {
        return self::problemes() === [];
    }

    /** Envoie un e-mail d'essai ; null si le serveur d'envoi l'a accepté, sinon le message d'erreur. */
    public static function essai(string $adresse): ?string
    {
        try {
            Mail::raw(
                "Bonjour,\n\nCet e-mail d'essai a été envoyé depuis le back office du site ACEP Burkina (Réglages › Paramètres du site).\n"
                ."S'il vous parvient, l'envoi des e-mails du site fonctionne : invitations, accusés de réception, alertes des services.\n\n"
                .'Expéditeur : '.config('mail.from.name').' <'.config('mail.from.address').'>',
                fn ($message) => $message->to($adresse)->subject('Essai d’envoi — site ACEP Burkina'),
            );

            return null;
        } catch (Throwable $e) {
            report($e);

            return $e->getMessage();
        }
    }
}
