<?php

namespace App\Support;

/**
 * Messages des contrôles de spatie/laravel-health, écrits en anglais dans la bibliothèque : traduits pour l'écran
 * Administration › Surveillance et pour l'e-mail d'alerte (gabarit resources/views/vendor/health/mail). Un message
 * inconnu reste tel quel. Les contrôles propres au site (app/Supervision) sont déjà en français.
 */
class Surveillance
{
    /** Résumés courts (mots seuls). */
    private const MOTS = [
        'Ok' => 'OK', 'Failed' => 'Échec', 'Warning' => 'Attention', 'Crashed' => 'Erreur',
        'Skipped' => 'Production seulement', 'Reachable' => 'Joignable', 'Unreachable' => 'Injoignable',
    ];

    /** Messages : motif => traduction ($1… = parties reprises). */
    private const MESSAGES = [
        '/^The disk is almost full \((\d+)% used\)\.$/' => 'Le disque du serveur est presque plein ($1 % utilisés) : faire de la place ou l’agrandir.',
        '/^The schedule did not run yet\.$/' => 'Les tâches planifiées n’ont encore jamais tourné : vérifier le cron du serveur (php artisan schedule:run chaque minute).',
        '/^The last run of the schedule was more than (\d+) minutes ago\.$/' => 'Les tâches planifiées n’ont pas tourné depuis plus de $1 minutes : vérifier le cron du serveur.',
        '/^Could not connect to the database: (.*)$/s' => 'Connexion à la base de données impossible : $1',
        '/^Could not set or retrieve an application cache value\.$/' => 'Le cache ne répond pas.',
        '/^An exception occurred with the application cache: (.*)$/s' => 'Erreur du cache : $1',
        '/^Configs are not cached\.$/' => 'Configuration non mise en cache : lancer php artisan optimize.',
        '/^Routes are not cached\.$/' => 'Adresses non mises en cache : lancer php artisan optimize.',
        '/^The events are not cached\.$/' => 'Événements non mis en cache : lancer php artisan optimize.',
        '/^Pinging .* (?:is failing|failed)\.$/' => 'La page d’accueil ne répond pas.',
    ];

    public static function francais(?string $texte): string
    {
        $texte = trim((string) $texte);
        if (isset(self::MOTS[$texte])) {
            return self::MOTS[$texte];
        }
        foreach (self::MESSAGES as $motif => $traduction) {
            if (preg_match($motif, $texte)) {
                return (string) preg_replace($motif, $traduction, $texte);
            }
        }

        return $texte;
    }
}
