<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Corbeille des pages du site : suppression définitive après 30 jours (PageSite::prunable). En production :
// cron « * * * * * php artisan schedule:run ».
Illuminate\Support\Facades\Schedule::command('model:prune')->daily();

// Sauvegardes (spatie/laravel-backup, config/backup.php) : chaque nuit la base et les fichiers déposés, archive chiffrée
// (BACKUP_ARCHIVE_PASSWORD) ; ménage selon la rétention, contrôle, et test de restauration chaque dimanche.
Illuminate\Support\Facades\Schedule::command('backup:clean')->dailyAt('01:00');
Illuminate\Support\Facades\Schedule::command('backup:run')->dailyAt('01:30');
Illuminate\Support\Facades\Schedule::command('backup:monitor')->dailyAt('07:00');
Illuminate\Support\Facades\Schedule::command('sauvegarde:tester')->weeklyOn(0, '04:00');

// Journal des opérations : entrées de plus de 365 jours supprimées (config/activitylog.php)
Illuminate\Support\Facades\Schedule::command('activitylog:clean')->dailyAt('02:50');
