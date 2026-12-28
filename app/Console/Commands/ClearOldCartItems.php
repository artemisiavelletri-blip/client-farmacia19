<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
class ClearOldCartItems extends Command
{
    protected $signature = 'cart:clear-old';
    protected $description = 'Elimina cart items vecchi di 7 giorni e aggiorna lo stock';
    public function handle()
    {
        $cutoff=Carbon::now()->subDays(7);
        DB::transaction(function()use($cutoff){
            $q=DB::table('cart_items')->where('updated_at','<',$cutoff);
            if(Schema::hasTable('f19_credit_checkout_attempts')) {
                $q->whereNotExists(function($sub){
                    $sub->selectRaw('1')->from('f19_credit_checkout_attempts as a')->whereColumn('a.user_id','cart_items.user_id')
                        ->whereIn('a.status',\App\Services\F19CreditCheckout::ACTIVE);
                });
            }
            // Lock exact cart rows and delete the same rows whose stock has been restored.
            $items=$q->orderBy('id')->lockForUpdate()->get(['id','product_id','quantity']);
            foreach($items->groupBy('product_id')->sortKeys() as $id=>$lines) {
                DB::table('products')->where('id',$id)->increment('stock',$lines->sum('quantity'));
            }
            if($items->isNotEmpty()){
                DB::table('cart_item_discount')->whereIn('cart_item_id',$items->pluck('id'))->delete();
                DB::table('cart_items')->whereIn('id',$items->pluck('id'))->delete();
            }
        },3);
        $this->info('Carrelli scaduti eliminati. I pagamenti con credito in corso restano protetti.');
    }
}
