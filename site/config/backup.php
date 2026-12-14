<?php

use App\Support\DestinataireSauvegardes;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\BackupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\CleanupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\CleanupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\HealthyBackupWasFoundNotification;
use Spatie\Backup\Notifications\Notifications\UnhealthyBackupWasFoundNotification;
use Spatie\Backup\Tasks\Cleanup\Strategies\DefaultStrategy;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumAgeInDays;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumStorageInMegabytes;
use Spatie\DbDumper\Compressors\GzipCompressor;

/*
 * Sauvegardes (§5.9 du cahier des charges, spatie/laravel-backup). Planification : routes/console.php.
 * Procédure de restauration : doc/exploitation.md ; test automatique : php artisan sauvegarde:tester.
 */
return [

    'backup' => [
        // Dossier des archives sur le disque de sauvegarde
        'name' => 'acep-officiel',

        'source' => [
            'files' => [
                // Le code est dans Git : seuls les fichiers déposés sont sauvegardés (pièces jointes, CV et
                // documents sur le disque privé ; illustrations et photos sur le disque public). Séparateur du système :
                // sous Windows, storage_path('app/x') mélange les deux séparateurs et relative_path ne s'appliquerait pas.
                'include' => [
                    storage_path('app').DIRECTORY_SEPARATOR.'private',
                    storage_path('app').DIRECTORY_SEPARATOR.'public',
                ],
                'exclude' => [
                    storage_path('app').DIRECTORY_SEPARATOR.'private'.DIRECTORY_SEPARATOR.'livewire-tmp',
                ],
                'follow_links' => false,
                'ignore_unreadable_directories' => false,
                'relative_path' => storage_path('app'),
            ],
            'databases' => [env('DB_CONNECTION', 'mysql')],
        ],

        // gzip (Linux) ; sous Windows (WAMP), Apache n'a pas gzip : copie .sql, compressée ensuite par l'archive ZIP
        'database_dump_compressor' => PHP_OS_FAMILY === 'Windows' ? null : GzipCompressor::class,
        'database_dump_file_timestamp_format' => null,
        'database_dump_filename_base' => 'database',
        'database_dump_file_extension' => '',

        'destination' => [
            'compression_method' => ZipArchive::CM_DEFAULT,
            'compression_level' => 9,
            'filename_prefix' => '',
            // Disques de destination (config/filesystems.php) : BACKUP_DISQUES=sauvegardes,distant…
            'disks' => explode(',', (string) env('BACKUP_DISQUES', 'sauvegardes')),
            'continue_on_failure' => false,
        ],

        'temporary_directory' => storage_path('app/backup-temp'),

        // Archives chiffrées (AES-256) : OBLIGATOIRE en production, elles contiennent des données personnelles.
        // Conserver ce mot de passe hors du serveur : sans lui, aucune restauration n'est possible.
        'password' => env('BACKUP_ARCHIVE_PASSWORD'),
        'encryption' => 'default',

        'verify_backup' => true,
        'tries' => 2,
        'retry_delay' => 60,
    ],

    // Alertes à « Alertes de supervision à » (Paramètres du site) : échecs seulement
    'notifications' => [
        'notifications' => [
            BackupHasFailedNotification::class => ['mail'],
            UnhealthyBackupWasFoundNotification::class => ['mail'],
            CleanupHasFailedNotification::class => ['mail'],
            // Réussites : pas d'e-mail (l'écran Sauvegardes et la supervision les montrent)
            BackupWasSuccessfulNotification::class => [],
            HealthyBackupWasFoundNotification::class => [],
            CleanupWasSuccessfulNotification::class => [],
        ],
        'notifiable' => DestinataireSauvegardes::class,
        'mail' => [
            // Remplacée à l'envoi par DestinataireSauvegardes (adresse des Paramètres du site)
            'to' => 'technique@genyx.bf',
            'from' => [
                'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
                'name' => env('MAIL_FROM_NAME', 'ACEP Burkina'),
            ],
        ],
        'slack' => ['webhook_url' => '', 'channel' => null, 'username' => null, 'icon' => null],
        'discord' => ['webhook_url' => '', 'username' => '', 'avatar_url' => ''],
        'webhook' => ['url' => ''],
    ],

    'log_channel' => null,

    // Contrôle quotidien (backup:monitor) : une sauvegarde de moins d'un jour, moins de 20 Go au total
    'monitor_backups' => [
        [
            'name' => 'acep-officiel',
            'disks' => explode(',', (string) env('BACKUP_DISQUES', 'sauvegardes')),
            'health_checks' => [
                MaximumAgeInDays::class => 1,
                MaximumStorageInMegabytes::class => 20000,
            ],
        ],
    ],

    /*
     * Rétention (à valider avec ACEP, §5.9) : toutes les sauvegardes 7 jours, une par jour 30 jours,
     * une par semaine 8 semaines, une par mois 6 mois, aucune au-delà. Une donnée purgée de la base
     * (durées de conservation, App\Support\Conservation) disparaît donc des sauvegardes au plus 6 mois après.
     */
    'cleanup' => [
        'strategy' => DefaultStrategy::class,
        'default_strategy' => [
            'keep_all_backups_for_days' => 7,
            'keep_daily_backups_for_days' => 30,
            'keep_weekly_backups_for_weeks' => 8,
            'keep_monthly_backups_for_months' => 6,
            'keep_yearly_backups_for_years' => 0,
            'delete_oldest_backups_when_using_more_megabytes_than' => 20000,
        ],
        'tries' => 1,
        'retry_delay' => 0,
    ],
];
