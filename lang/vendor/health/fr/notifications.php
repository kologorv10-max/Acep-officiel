<?php

// Objet de l'e-mail d'alerte de la surveillance du site (spatie/laravel-health) ; corps : resources/views/vendor/health/mail
return [
    'laravel_health' => 'Surveillance du site',
    'check_failed_mail_subject' => 'Surveillance du site :application_name : problème détecté',
    'check_failed_mail_body' => 'Les contrôles suivants signalent un problème :',
    'check_failed_slack_message' => 'Surveillance du site :application_name : problème détecté.',
    'check_failed_teams_message' => 'Surveillance du site :application_name : problème détecté.',
    'health_results' => 'Surveillance du site',
    'check_results_from' => 'Résultats des contrôles du',
];
