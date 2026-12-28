<?php
namespace App\Services;

use App\Models\User;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Doctor;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use App\Services\F19OrderBalance as Balance;

class F19CreditCheckout
{
    const TABLE='f19_credit_checkout_attempts';
    const ACTIVE=['awaiting','creating','approved','capturing','uncertain','paid_pending_order'];
    public static function ready(): bool { return Balance::selectionReady() && Schema::hasTable(self::TABLE); }
    public static function active(int $uid) {
        return self::ready()?DB::table(self::TABLE)->where('user_id',$uid)->whereIn('status',self::ACTIVE)->latest('id')->first():null;
    }
    public static function assertIdle(int $uid): void {
        if(self::active($uid)) Balance::fail('Hai un pagamento con credito in corso. Verifica prima il pagamento dal checkout del sito.');
    }
    public static function get(string $id) { return DB::table(self::TABLE)->where('request_id',$id)->first(); }
    public static function update($a,array $changes): void { DB::table(self::TABLE)->where('id',$a->id)->update($changes+['updated_at'=>now()]); }
    private static function cartIdentity($items):array {
        return $items->map(fn($i)=>[(int)$i->id,(int)$i->product_id,(int)$i->quantity])->values()->all();
    }

    // Only a payment attempt is saved here. Neither an Order nor a credit movement exists yet.
    // The existing cart continues to reserve stock until payment succeeds.
    public static function prepare($uid,array $v,$prescriber,?array $selection):object {
        return DB::transaction(function()use($uid,$v,$prescriber,$selection){
            $user=User::whereKey($uid)->lockForUpdate()->firstOrFail();
            if($old=self::get($v['request_id'])) {
                abort_unless((int)$old->user_id===$uid,404); return $old;
            }
            self::assertIdle($uid);
            $shipping=$user->shippingAddresses()->find($v['shipping_address']);
            if(!CheckoutDetails::ready($user)||!CheckoutDetails::addressReady($shipping,true)) Balance::fail('Completa i dati di spedizione e fatturazione.');
            $items=$user->cartItems()->orderBy('id')->lockForUpdate()->get();
            if($items->isEmpty()) Balance::fail('Carrello vuoto.');
            $products=Product::whereIn('id',$items->pluck('product_id')->unique())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $items->load(['discounts','product.iva']);
            foreach($items as $item) if(!$products->has($item->product_id)||!$item->product||!$item->product->iva||$item->quantity<=0) Balance::fail('Carrello da aggiornare.');
            $coupons=$items->pluck('discounts')->flatten()->unique('id');
            if($coupons->count()>1) Balance::fail('Coupon non compatibili.');
            $coupon=$coupons->first();
            if($coupon&&$coupon->max_use&&Order::where('user_id',$uid)->where('coupon_id',$coupon->id)->where('status','!=','cancelled')->count()>=$coupon->max_use) Balance::fail('Coupon non più utilizzabile.');
            if($coupon && (!$coupon->isValid()||!empty($coupon->archived_at))) Balance::fail('Coupon non più attivo. Aggiorna il carrello.');
            if($coupon && $items->contains(fn($item)=>$item->discounts->count()!==1 || (int)$item->discounts->first()->id!==(int)$coupon->id))
                Balance::fail('Coupon incoerente. Aggiorna il carrello.');
            $total=Balance::cents($user->cart_total);$credit=min($total,Balance::availableBalance($uid));
            if($total!==(int)$v['expected_total'] || $credit!==(int)$v['expected_credit'] || $credit<=0 || $total<=0) Balance::fail('Totale o credito cambiato. Ricarica il checkout.');
            $due=$total-$credit;
            if($due>0&&!$selection) Balance::fail('Seleziona un metodo di pagamento.');
            [$method,$channel,$card]=$due>0?$selection:['paypal',null,null];
            $fee=$due>0&&$method==='cash_on_delivery'?200:0;
            $discount=Balance::cents($user->cart_discount);$shippingCents=Balance::cents($user->cart_shipping_cost);
            if($discount>99999 || $total+$fee>99999999) Balance::fail('Totale o coupon non supportato.');
            if($coupon?->doctor_id) $prescriber=$discount>0?$coupon->doctor?->token:null;
            $doctor=$prescriber?Doctor::where('token',$prescriber)->first():null;
            $noIva=Balance::cents($items->sum->subtotalnoiva);$vat=Balance::cents($items->sum->totalvat);
            if(abs($noIva+$vat-$discount+$shippingCents-$total)>1) Balance::fail('Totali del carrello non coerenti.');
            $order=['user_id'=>$uid,'prescriber_id'=>$prescriber,'subtotal'=>Balance::decimal($noIva),'total_vat'=>Balance::decimal($vat),
                'shipping_cost'=>Balance::decimal($shippingCents),'total'=>Balance::decimal($total+$fee),'payment_method'=>$method,'payment_gateway'=>'f19_credit',
                'status'=>'pending','address'=>$shipping->address,'cap'=>$shipping->cap,'city_id'=>$shipping->city_id,'phone'=>$shipping->phone,'recipient_name'=>$shipping->recipient_name,'note'=>$shipping->note,
                'coupon_id'=>$discount>0?$coupon?->id:null,'couponDiscount'=>$discount>0?Balance::decimal($discount):null];
            $fixed=$coupon&&$discount>0&&$coupon->fixDiscount;
            $fixedBase=$fixed?$items->filter(fn($line)=>$coupon->appliesToProduct($line->product))->sum->subtotal:0;
            $remain=$fixed?min($fixedBase,$discount/100):0;
            $left=$fixed?$items->filter(fn($line)=>$coupon->appliesToProduct($line->product))->count():0;
            $lines=[];
            foreach($items as $item) {
                $p=$item->product;$netLine=(float)$item->subtotal;
                if($fixed&&$fixedBase>0&&$coupon->appliesToProduct($p)) {
                    $left--; $allocated=$left===0?$remain:min($remain,round(min($fixedBase,$discount/100)*$netLine/$fixedBase,2));
                    $remain-=$allocated;$netLine=max(0,$netLine-$allocated);
                }
                $snapshot=$doctor?$doctor->snapshotForProduct($p,$netLine):[];
                $lines[]=array_merge(['product_id'=>$p->id,'product_name'=>$p->name,'price'=>$p->final_price,
                    'vat_percentage'=>$p->iva->percentage,'quantity'=>$item->quantity,'subtotal'=>$item->subtotalnoiva,'vat_amount'=>$item->totalvat],$snapshot);
            }
            // Do not start a new checkout before the admin migration and shared balance service are deployed.
            if(!Schema::hasColumn(self::TABLE,'credit_deferred'))Balance::fail('Il pagamento con credito è temporaneamente non disponibile.');
            $data=['credit_deferred'=>true,'user_id'=>$uid,'request_id'=>$v['request_id'],'status'=>'awaiting','method'=>$method,'channel'=>$channel,
                'total_cents'=>$total+$fee,'credit_cents'=>$credit,'due_cents'=>$due+$fee,'cod_fee_cents'=>$fee,
                'snapshot'=>Crypt::encryptString(json_encode(['order'=>$order,'lines'=>$lines,'cart'=>self::cartIdentity($items),'shipping_id'=>$shipping->id],JSON_THROW_ON_ERROR)),
                'created_at'=>now(),'updated_at'=>now()];
            if($due>0 && $method==='stripe') $data+=['cod_trans'=>'PS'.strtoupper(bin2hex(random_bytes(10))),
                'contract'=>$card?(string)$card->stripe_payment_method_id:'NC_'.strtoupper(bin2hex(random_bytes(12))),
                'request_type'=>$card?'PR':'PP'];
            if($due>0 && $method==='paypal') $data['capture_key']=(string)Str::uuid();
            DB::table('cart_items')->whereIn('id',$items->pluck('id'))->update(['updated_at'=>now()]);
            DB::table(self::TABLE)->insert($data);
            return self::get($v['request_id']);
        },3);
    }

    public static function release($a):void {
        DB::transaction(function()use($a){
            DB::table('users')->where('id',$a->user_id)->lockForUpdate()->first();
            $a=DB::table(self::TABLE)->where('id',$a->id)->lockForUpdate()->first();
            if(!$a||$a->status==='cancelled')return;
            if(!in_array($a->status,['awaiting','creating','uncertain','approved'],true)||$a->verified_at||$a->capture_started_at||$a->order_id)
                Balance::fail('Pagamento da verificare prima di annullare.');
            // Only reverse a real, legacy debit. New attempts have no ledger movement.
            if(empty($a->credit_deferred)) {
                $hold=DB::table('f19_credit_entries')->where('entry_key','hold-'.$a->request_id)->lockForUpdate()->first();
                if(!$hold||$hold->order_id||(int)$hold->amount_cents!==-(int)$a->credit_cents||(int)$hold->user_id!==(int)$a->user_id)
                    Balance::fail('Prenotazione credito precedente da verificare.');
                Balance::ledger((int)$a->user_id,null,(int)$a->credit_cents,'checkout_release','Credito riservato restituito','release-'.$a->request_id);
            }
            DB::table('cart_items')->where('user_id',$a->user_id)->update(['updated_at'=>now()]);
            self::update($a,['status'=>'cancelled']);
        },3);
    }

    // Only invoke after verified payment, or for offline / zero residual orders.
    public static function finalize($a):array {
        return DB::transaction(function()use($a){
            $user=User::whereKey($a->user_id)->lockForUpdate()->firstOrFail();
            $a=DB::table(self::TABLE)->where('id',$a->id)->lockForUpdate()->first();
            if($a->order_id)return [Order::findOrFail($a->order_id),false];
            $offline=in_array($a->method,['bank_transfer','cash_on_delivery'],true);
            $paid=(int)$a->due_cents===0||$a->status==='paid_pending_order'&&$a->verified_at;
            if($a->status==='cancelled'||(!$offline&&!$paid)) Balance::fail('Pagamento non confermato.');
            $snapshot=json_decode(Crypt::decryptString($a->snapshot),true,512,JSON_THROW_ON_ERROR);
            $items=$user->cartItems()->orderBy('id')->lockForUpdate()->get();
            // Never silently alter a cart changed by a parallel session or an administrator.
            if(self::cartIdentity($items)!==$snapshot['cart']) Balance::fail('Carrello modificato durante il pagamento. Contatta l’assistenza, non ripetere il pagamento.');
            $hold=null;
            if(empty($a->credit_deferred)) {
                $hold=DB::table('f19_credit_entries')->where('entry_key','hold-'.$a->request_id)->lockForUpdate()->first();
                if(!$hold||$hold->order_id||(int)$hold->amount_cents!==-(int)$a->credit_cents||(int)$hold->user_id!==(int)$a->user_id)
                    Balance::fail('Prenotazione credito non valida.');
            }
            do{$number=strtoupper(Str::random(10));}while(Order::where('order_number',$number)->exists());
            $order=Order::create(array_merge($snapshot['order'],['order_number'=>$number,'payment_status'=>$paid?'paid':'pending',
                'paid_at'=>$paid?now():null,'transaction_id'=>$a->paypal_order_id??$a->cod_trans]));
            foreach($snapshot['lines'] as $line) OrderItem::create(array_merge($line,['order_id'=>$order->id]));
            if($hold) {
                DB::table('f19_credit_entries')->where('id',$hold->id)->update(['order_id'=>$order->id,'kind'=>'checkout_use','description'=>'Credito utilizzato per ordine #'.$number,'updated_at'=>now()]);
            } else {
                // Both the reservation removal and actual debit occur atomically, under the user lock.
                // A failed ledger insert rolls back order, booking release and all changes.
                self::update($a,['status'=>'completed','order_id'=>$order->id]);
                Balance::ledger((int)$a->user_id,$order->id,-(int)$a->credit_cents,'checkout_use','Credito utilizzato per ordine #'.$number,'checkout-'.$a->request_id);
            }
            DB::table('f19_order_balances')->insert(['order_id'=>$order->id,'user_id'=>$a->user_id,'kind'=>'credit_checkout',
                'original_cents'=>$a->total_cents,'total_cents'=>$a->total_cents,'original_payment_method'=>$a->method,
                'selected_payment_method'=>$a->due_cents?$a->method:null,'wallet_used_cents'=>$a->credit_cents,'due_cents'=>$a->due_cents,
                'received_cents'=>$paid?$a->due_cents:0,'cod_fee_cents'=>$a->cod_fee_cents,'status'=>$paid?'settled':'external_due',
                'paypal_order_id'=>$a->paypal_order_id,'paypal_capture_id'=>$a->paypal_capture_id,'paypal_state'=>$a->paypal_capture_id?'completed':null,
                'method_selected_at'=>now(),'after_json'=>json_encode(['checkout_channel'=>$a->channel??$a->method],JSON_THROW_ON_ERROR),
                'paid_at'=>$paid?now():null,'created_at'=>now(),'updated_at'=>now()]);
            DB::table('cart_item_discount')->whereIn('cart_item_id',$items->pluck('id'))->delete();
            DB::table('cart_items')->whereIn('id',$items->pluck('id'))->delete();
            $user->shippingAddresses()->update(['default'=>null]);
            $user->shippingAddresses()->whereKey($snapshot['shipping_id'])->update(['default'=>1]);
            $user->prescriber_id=null;$user->save();
            self::update($a,['status'=>'completed','order_id'=>$order->id]);
            return [$order,true];
        },3);
    }
}
