<?php

/*
 * Réglages de Livewire propres au site (le reste : valeurs de la bibliothèque, fusionnées au premier niveau).
 * Envoi des fichiers du back office : 20 Mo (Documents), au lieu des 12 Mo par défaut ; chaque champ garde sa limite.
 */
return [
    'temporary_file_upload' => [
        'disk' => null,
        'rules' => ['required', 'file', 'max:20480'],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4', 'mov', 'avi', 'wmv', 'mp3', 'm4a', 'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],
];
