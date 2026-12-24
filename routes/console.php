<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Aggiorna tracking ogni 10 minuti
Schedule::command('app:update-tracking')
    ->everyTenMinutes()
    ->withoutOverlapping();

// Pulisce carrelli vecchi ogni giorno a mezzanotte
Schedule::command('cart:clear-old')
    ->dailyAt('00:00')
    ->withoutOverlapping();

Schedule::command('app:site-map-update')
    ->dailyAt('03:00')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('merchant:generate-feed')
    ->dailyAt('23:00')
    ->withoutOverlapping();

Schedule::command('farmacia19:paypal:reconcile --limit=100')
    ->everyFiveMinutes()
    ->withoutOverlapping();
// Riconciliazione generale del catalogo, come sicurezza.
Schedule::command('farmacia19:search-sync')
    ->everyThirtyMinutes()
    ->withoutOverlapping(180)
    ->runInBackground()
    ->when(fn () => (bool) config('f19-search.enabled', false));

// Sincronizzazione incrementale dei prodotti modificati nel database.
Schedule::command('farmacia19:search-sync --changes')
    ->everyFiveSeconds()
    ->withoutOverlapping(180)
    ->runInBackground()
    ->when(fn () => (bool) config('f19-search.enabled', false)
        && (bool) config('f19-search.live_enabled', false));

// F19 RELATED: schedulazioni indipendenti.
require __DIR__.'/f19-related.php';

require __DIR__.'/f19-analytics-console.php';

// Rotazione offerte homepage Farmacia19
require __DIR__.'/f19-home-offers-schedule.php';
