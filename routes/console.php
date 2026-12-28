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

// Saldi PayPal: non genera nuovi ordini PayPal. Verifica e completa solo i riferimenti già persistiti.
Artisan::command('farmacia19:balance-reconcile {--limit=30}', function(){
    if(!\App\Services\F19OrderBalance::ready() || !\App\Services\F19BalancePaypal::configured()) return;
    $rows=\Illuminate\Support\Facades\DB::table('f19_order_balances')->where('status','due')->whereNotNull('paypal_order_id')
       ->whereIn('paypal_state',['created','capturing','capture_uncertain'])->orderBy('updated_at')->limit(max(1,min(100,(int)$this->option('limit'))))->get();
    $ok=0;
    foreach($rows as $b){
        $lock=\Illuminate\Support\Facades\Cache::lock('f19-balance-paypal-'.$b->order_id,180);
        if(!$lock->get())continue;
        try{if(app(\App\Services\F19BalancePaypal::class)->complete((int)$b->order_id,(int)$b->user_id))$ok++;}
        catch(\Throwable $e){report($e);}
        finally{
            // Rotate unconfirmed attempts to avoid starving later records.
            \Illuminate\Support\Facades\DB::table('f19_order_balances')->where('id',$b->id)->where('status','due')->update(['updated_at'=>now()]);
            $lock->release();
        }
    }
    $this->info("Saldi PayPal confermati: ".$ok." / ".$rows->count());
})->purpose('Riconcilia saldi PayPal di ordini modificati o con credito');
Schedule::command('farmacia19:balance-reconcile --limit=30')->everyFiveMinutes()->withoutOverlapping();

// Gift Card: riconciliazione e invii.
require __DIR__ . '/f19-gift-console.php';
