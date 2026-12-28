<?php
use App\Services\{F19GiftCards as Gift,F19GiftPaypal,F19BalancePaypal};
use Illuminate\Support\Facades\{Artisan,Schedule,Schema};

Artisan::command('farmacia19:gift-cards-process {--limit=30}',function(){
    if(!Schema::hasTable('f19_gift_cards'))return;
    $limit=max(1,min(100,(int)$this->option('limit')));
    if(F19BalancePaypal::configured()){
        $pending=Gift::table()->where('status','pending')->where('method','paypal')->whereNotNull('paypal_order_id')->oldest('updated_at')->limit($limit)->get();
        foreach($pending as $g){
            try{app(F19GiftPaypal::class)->complete($g);}catch(\Throwable $e){report($e);}
            finally{Gift::table()->where('id',$g->id)->where('status','pending')->update(['updated_at'=>now()]);}
        }
    }
    foreach(Gift::table()->whereIn('status',['paid','redeemed'])->where('method','!=','manual')->whereNull('sender_notified_at')
        ->where(fn($q)=>$q->whereNull('sender_attempt_at')->orWhere('sender_attempt_at','<=',now()->subMinutes(5)))
        ->oldest('sender_attempt_at')->limit($limit)->get() as $g){
        try{Gift::notifyBuyer($g->id);}catch(\Throwable $e){report($e);}
    }
    foreach(Gift::table()->where('status','paid')->whereNull('sent_at')->where('deliver_at','<=',now())
        ->where(fn($q)=>$q->whereNull('expires_at')->orWhere('expires_at','>',now()))
        ->where(fn($q)=>$q->whereNull('delivery_attempt_at')->orWhere('delivery_attempt_at','<=',now()->subMinutes(5)))
        ->oldest('deliver_at')->limit($limit)->get() as $g){
        try{Gift::deliver($g->id);}catch(\Throwable $e){report($e);}
    }
    $this->info('Gift Card: verifiche e invii conclusi.');
})->purpose('Riconcilia pagamenti PayPal e invia le Gift Card confermate');
Schedule::command('farmacia19:gift-cards-process --limit=30')->everyMinute()->withoutOverlapping(10);
