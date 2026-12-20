<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\F19AnonymousStatistics;
use App\Services\F19PersonalStatistics;
Artisan::command('farmacia19:statistics-flush', function () {
    $this->info('Batch aggregati: '.F19AnonymousStatistics::flush());
});
Artisan::command('farmacia19:statistics-status', function () {
    $dir=storage_path('app/f19-analytics');
    $this->line('Anonime: '.(config('f19-analytics.enabled')?'ATTIVE':'DISATTIVATE'));
    $this->line('Directory spool: '.(is_dir($dir)&&is_writable($dir)?'scrivibile':'ASSENTE/NON SCRIVIBILE'));
    $this->line('Incrementi in attesa (byte): '.(is_file($dir.'/active.ndjson')?filesize($dir.'/active.ndjson'):0));
    $this->line('Batch in attesa: '.count(glob($dir.'/batch-*.ndjson')?:[]));
    if (!Schema::hasTable('f19_stat_daily')) { $this->error('Migrazione statistiche mancante'); return 1; }
    $today=now('Europe/Rome')->toDateString();
    $this->line('Oggi: '.$today);
    foreach(DB::table('f19_stat_daily')->where('day',$today)->selectRaw('channel,metric,SUM(hits) AS hits')->groupBy('channel','metric')->get() as $row)
        $this->line($row->channel.' '.$row->metric.': '.$row->hits);
    $this->line('Ultimo giorno registrato: '.(DB::table('f19_stat_daily')->max('day')??'nessuno'));
});
Artisan::command('farmacia19:personal-statistics-cleanup {--purge-legacy}', function () {
    if ($this->option('purge-legacy')) {
        if (!$this->confirm('Eliminare definitivamente TUTTO il vecchio storico individuale product_views? Gli ordini e views_count restano intatti.')) return;
        if (Schema::hasTable('product_views')) $this->info('Righe storiche eliminate: '.DB::table('product_views')->delete());
    }
    F19PersonalStatistics::cleanup();
    $this->info('Pulizia statistiche individuali completata.');
});
Schedule::command('farmacia19:statistics-flush')->everyMinute()->withoutOverlapping(10);
Schedule::command('farmacia19:personal-statistics-cleanup')->dailyAt('03:20')->withoutOverlapping();
