<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/** Prune Telescope entries older than 48 hours so the table does not grow without bound. */
Schedule::command('telescope:prune --hours=48')->daily()->withoutOverlapping();

/** Delete direct uploads never saved with a record once their token expired (config/uploads.php). */
Schedule::command('uploads:prune')->hourly()->withoutOverlapping();
