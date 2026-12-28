<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class F19OrderBalance
{
    public static function cents($amount): int { return (int) round((float) $amount * 100); }
    public static function decimal(int $cents): string { return number_format($cents / 100, 2, '.', ''); }
    public static function money(int $cents): string { return '€ '.number_format($cents / 100, 2, ',', '.'); }
    public static function ready(): bool { return Schema::hasTable('f19_order_balances') && Schema::hasTable('f19_credit_entries'); }
    public static function record(int $orderId) { return self::ready() ? DB::table('f19_order_balances')->where('order_id',$orderId)->first() : null; }
    public static function balance(int $userId): int { return self::ready() ? (int) DB::table('f19_credit_entries')->where('user_id',$userId)->sum('amount_cents') : 0; }
    // Pending checkouts reserve spending capacity, not a financial ledger movement.
    // Old attempts have already debited the ledger and must not be subtracted twice.
    public static function reserved(int $userId): int {
        if(!Schema::hasTable('f19_credit_checkout_attempts') || !Schema::hasColumn('f19_credit_checkout_attempts','credit_deferred')) return 0;
        return (int) DB::table('f19_credit_checkout_attempts')->where('user_id',$userId)->where('credit_deferred',true)
            ->whereIn('status',['awaiting','creating','approved','capturing','uncertain','paid_pending_order'])->sum('credit_cents');
    }
    public static function availableBalance(int $userId): int {
        return max(0,self::balance($userId)-self::reserved($userId));
    }
    public static function fail(string $message): never { throw ValidationException::withMessages(['balance'=>$message]); }
    public static function ledger(int $user, ?int $order, int $amount, string $kind, string $description, string $key, ?int $admin = null): void {
        // Caller must hold a row lock on users.id inside the same transaction.
        if ($amount === 0) return;
        if ($amount < 0 && self::availableBalance($user) < -$amount) self::fail('Credito disponibile insufficiente.');
        DB::table('f19_credit_entries')->insert(['user_id'=>$user,'order_id'=>$order,'amount_cents'=>$amount,'kind'=>$kind,'description'=>$description,'entry_key'=>$key,'admin_id'=>$admin,'created_at'=>now(),'updated_at'=>now()]);
    }
    public static function hasOutstanding(int $userId):bool {
        return self::ready() && (self::balance($userId)>0 || DB::table('f19_order_balances')->where('user_id',$userId)
            ->where(fn($q)=>$q->whereIn('status',['due','external_due'])->orWhere('excess_status','pending'))->exists());
    }
    public static function blockLegacy($order): bool { return self::record((int)$order->id) !== null; }
    public static function shippingBlock($record): bool {
        return $record && ($record->status === 'due' || $record->status === 'cancelled' || ($record->excess_status === 'pending'));
    }

    public static function methodLabel(?string $method): string {
        return match($method) {
            'stripe'=>'Carta (Nexi)', 'paypal'=>'PayPal', 'bank_transfer'=>'Bonifico',
            'cash_on_delivery'=>'Contrassegno', default=>'Da scegliere',
        };
    }
    public static function checkoutMethodLabel($record): string {
        if(!$record->due_cents) return 'Credito Farmacia19';
        $method=$record->selected_payment_method??null;
        if(!$method) return 'Da scegliere';
        if($record->kind==='credit_checkout' && $method==='stripe') {
            $snapshot=json_decode($record->after_json??'',true);
            if(is_array($snapshot)) {
                if(($snapshot['checkout_channel']??null)==='applepay') return 'Apple Pay';
                if(($snapshot['checkout_channel']??null)==='googlepay') return 'Google Pay';
            }
        }
        return self::methodLabel($method);
    }
    public static function excessActions(?string $method): array {
        return match($method) {
            'stripe','paypal'=>['credit','refund'],
            'bank_transfer'=>['credit'],
            default=>[],
        };
    }
    public static function excessResolution($record): ?string {
        if (!$record) return null;
        $snapshot=json_decode($record->after_json??'',true);
        $choice=is_array($snapshot)?($snapshot['excess_resolution']??null):null;
        return in_array($choice,['credit','refund'],true)?$choice:null;
    }
    public static function selectionReady(): bool {
        return self::ready() && Schema::hasColumn('f19_order_balances','selected_payment_method')
            && Schema::hasTable('f19_balance_nexi_attempts');
    }
    public static function nexiPending(int $id): bool {
        return Schema::hasTable('f19_balance_nexi_attempts') && DB::table('f19_balance_nexi_attempts')
            ->where('order_id',$id)->where('status','created')->exists();
    }
    public static function codFee($order,$record): int {
        return isset($record->cod_fee_cents) ? (int)$record->cod_fee_cents : ($order->payment_method==='cash_on_delivery'?200:0);
    }

    // Only orders paid entirely via wallet, or where no external amount has been captured,
    // are eligible for automatic cancellation. Other refunds require accounting reconciliation.
    public static function cancelWalletOrder(int $orderId, int $userId): void {
        DB::transaction(function () use ($orderId,$userId) {
            DB::table('users')->where('id',$userId)->lockForUpdate()->first();
            $order = DB::table('orders')->where('id',$orderId)->where('user_id',$userId)->lockForUpdate()->first();
            $b = DB::table('f19_order_balances')->where('order_id',$orderId)->lockForUpdate()->first();
            if (!$order || !$b || $b->kind !== 'credit_checkout' || $b->original_paid_cents || $b->received_cents
                || $b->paypal_capture_id || self::nexiPending($orderId) || in_array($b->paypal_state,['capturing','capture_uncertain','completed'],true)
                || !in_array($order->status,['pending','processing'],true) || $order->tracking_number
                || DB::table('doctor_commission_settlement_orders')->where('active_order_id',$orderId)->exists()
                || DB::table('order_returns')->where('order_id',$orderId)->exists()
                || DB::table('order_refunds')->where('order_id',$orderId)->exists())
                self::fail('Per questo ordine occorre contattare l’assistenza per il rimborso.');
            $items = DB::table('order_items')->where('order_id',$orderId)->orderBy('product_id')->get();
            foreach ($items as $item) {
                DB::table('products')->where('id',$item->product_id)->increment('stock',$item->quantity);
            }
            self::ledger($userId,$orderId,(int)$b->wallet_used_cents,'checkout_return','Credito restituito per ordine annullato','return-'.$orderId);
            DB::table('f19_order_balances')->where('id',$b->id)->update(['status'=>'cancelled','updated_at'=>now()]);
            DB::table('orders')->where('id',$orderId)->update(['status'=>'cancelled','payment_status'=>'refunded','updated_at'=>now()]);
        },3);
    }
}
