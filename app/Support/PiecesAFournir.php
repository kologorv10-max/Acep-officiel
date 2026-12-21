<?php

namespace App\Support;

/** Pièces demandées en agence (FAQ officielle d'ACEP), rappelées après l'envoi d'une demande et dans l'e-mail au client. */
class PiecesAFournir
{
    /** @return list<string> dans la langue courante */
    public static function liste(bool $morale = false): array
    {
        return $morale ? [
            __('Photo d’identité des mandataires'),
            __('Photocopie simple de la CNIB ou du passeport des mandataires'),
            __('Extrait RCCM et numéro IFU'),
            __('Justificatif d’adresse du siège (facture d’eau ou d’électricité)'),
            __('Pour certaines professions : agrément ou autorisation d’exercer'),
            __('Association ou fondation : récépissé, statuts et règlement intérieur'),
        ] : [
            __('Une photo d’identité'),
            __('Photocopie simple de la CNIB ou du passeport'),
            __('Justificatif de résidence (facture d’eau ou d’électricité, ou certificat de résidence)'),
            __('Pour certaines professions : agrément ou autorisation d’exercer'),
            __('Pour les entreprises : extrait RCCM et numéro IFU'),
        ];
    }
}
