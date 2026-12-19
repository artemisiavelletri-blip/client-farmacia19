<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\F19AnonymousStatistics;
Artisan::command('farmacia19:statistics-flush', function () {
    $this->info('Batch aggregati: '.F19AnonymousStatistics::flush());
});
Schedule::command('farmacia19:statistics-flush')->everyMinute()->withoutOverlapping(10);
