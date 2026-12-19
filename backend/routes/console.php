<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Libère chaque minute les sièges bloqués par des réservations en ligne non payées.
| En production, lancer le planificateur : php artisan schedule:run (cron chaque minute).
*/
Schedule::command('bookings:expire')->everyMinute()->withoutOverlapping();
