<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Corbeille des pages du site : suppression définitive après 30 jours (PageSite::prunable). En production :
// cron « * * * * * php artisan schedule:run ».
Illuminate\Support\Facades\Schedule::command('model:prune')->daily();
