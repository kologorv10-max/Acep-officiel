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

// Surveillance du site (EX 4.13.1, spatie/laravel-health) : contrôles toutes les 5 minutes, alerte par e-mail à l'équipe
// technique (une par heure au plus) ; battement des tâches planifiées chaque minute (contrôle en échec si cron s'arrête) ;
// historique des résultats gardé 30 jours.
Illuminate\Support\Facades\Schedule::command(\Spatie\Health\Commands\RunHealthChecksCommand::class)->everyFiveMinutes();
Illuminate\Support\Facades\Schedule::command(\Spatie\Health\Commands\ScheduleCheckHeartbeatCommand::class)->everyMinute();
Illuminate\Support\Facades\Schedule::command('model:prune', ['--model' => [\Spatie\Health\Models\HealthCheckResultHistoryItem::class]])->dailyAt('02:40');

// Journal des opérations : entrées de plus de 365 jours supprimées (config/activitylog.php)
Illuminate\Support\Facades\Schedule::command('activitylog:clean')->dailyAt('02:50');

// Statistiques de fréquentation (Site web › Statistiques) : visiteurs des jours passés comptés, empreintes du jour et sel
// supprimés, statistiques de plus de 25 mois retirées
Illuminate\Support\Facades\Schedule::call(fn () => App\Support\Statistiques::consolider())->name('statistiques:consolider')->dailyAt('00:05');
