<?php

use Illuminate\Support\Facades\Schedule;

// Indipendente dalla ricerca pubblica, senza sostituire le schedulazioni esistenti.
Schedule::command('farmacia19:related-sync')
    ->dailyAt('04:20')->withoutOverlapping(180)->runInBackground()
    ->when(fn () => (bool) config('f19-related.enabled', false));
Schedule::command('farmacia19:related-sync --changes')
    ->everyFiveSeconds()->withoutOverlapping(180)->runInBackground()
    ->when(fn () => (bool) config('f19-related.enabled', false)
        && (bool) config('f19-related.live_enabled', false));
