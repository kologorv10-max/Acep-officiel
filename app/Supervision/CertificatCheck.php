<?php

namespace App\Supervision;

use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;

/**
 * Validité du certificat HTTPS du domaine d'APP_URL (§5.2 : renouvellement automatique à surveiller).
 * Alerte 21 jours avant l'expiration, échec à 7 jours ou si le certificat est illisible.
 */
class CertificatCheck extends Check
{
    protected ?string $label = 'Certificat HTTPS';

    public function run(): Result
    {
        $hote = parse_url(config('app.url'), PHP_URL_HOST);
        if (parse_url(config('app.url'), PHP_URL_SCHEME) !== 'https' || ! $hote) {
            return Result::make()->shortSummary('Sans HTTPS')->failed('APP_URL n\'est pas en https.');
        }

        $contexte = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'SNI_enabled' => true, 'peer_name' => $hote]]);
        $flux = @stream_socket_client("ssl://{$hote}:443", $code, $erreur, 10, STREAM_CLIENT_CONNECT, $contexte);
        $certificat = $flux ? openssl_x509_parse(stream_context_get_params($flux)['options']['ssl']['peer_certificate'] ?? '') : false;
        if (! $certificat) {
            return Result::make()->shortSummary('Illisible')->failed("Certificat de {$hote} illisible : {$erreur}");
        }

        $jours = (int) floor(($certificat['validTo_time_t'] - time()) / 86400);
        $resultat = Result::make()->meta(['jours_restants' => $jours])->shortSummary("{$jours} jours");

        return match (true) {
            $jours < 7 => $resultat->failed("Le certificat de {$hote} expire dans {$jours} jours."),
            $jours < 21 => $resultat->warning("Le certificat de {$hote} expire dans {$jours} jours : vérifier son renouvellement automatique."),
            default => $resultat->ok(),
        };
    }
}
