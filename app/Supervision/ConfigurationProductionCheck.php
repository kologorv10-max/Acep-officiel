<?php

namespace App\Supervision;

use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;

/**
 * Réglages indispensables en production : anti-robot des formulaires (§5.4), envoi réel des e-mails,
 * adresse en https, mode débogage coupé.
 */
class ConfigurationProductionCheck extends Check
{
    protected ?string $label = 'Configuration de production';

    public function run(): Result
    {
        $problemes = array_keys(array_filter([
            'clés Cloudflare Turnstile absentes' => ! config('services.turnstile.site') || ! config('services.turnstile.secret'),
            'e-mails non envoyés (MAIL_MAILER = '.config('mail.default').')' => in_array(config('mail.default'), ['log', 'array'], true),
            'APP_URL sans https' => ! str_starts_with((string) config('app.url'), 'https://'),
            'mode débogage actif' => (bool) config('app.debug'),
            'cookie de session non réservé au HTTPS (SESSION_SECURE_COOKIE)' => ! config('session.secure'),
            'archives de sauvegarde sans mot de passe (BACKUP_ARCHIVE_PASSWORD)' => blank(config('backup.backup.password')),
        ]));

        return $problemes
            ? Result::make()->shortSummary(count($problemes).' problème(s)')->failed('À corriger : '.implode(' ; ', $problemes).'.')
            : Result::make()->shortSummary('OK')->ok();
    }
}
