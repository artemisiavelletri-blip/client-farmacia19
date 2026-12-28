<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AdminCartCoupons
{
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['coupon' => $message]);
    }

    private function manual($coupon, $doctorTokens): bool
    {
        return $coupon && $coupon->doctor_id === null
            && !$doctorTokens->contains(mb_strtolower(trim((string) $coupon->name)));
    }

    private function valid($coupon): bool
    {
        $today = now()->toDateString();
        return $coupon && $coupon->active && empty($coupon->archived_at)
            && (!$coupon->start_date || substr($coupon->start_date, 0, 10) <= $today)
            && (!$coupon->end_date || substr($coupon->end_date, 0, 10) >= $today)
            && ((float) $coupon->percentage > 0 || (float) $coupon->fixDiscount > 0)
            && (float) $coupon->percentage <= 100 && (float) $coupon->percentage >= 0
            && (float) $coupon->fixDiscount >= 0
            && !((float) $coupon->percentage > 0 && (float) $coupon->fixDiscount > 0);
    }

    private function matches($coupon, $product): bool
    {
        if (!$product) return false;
        if ($coupon->all_products) return true;
        if ($coupon->product_id && (int) $coupon->product_id === (int) $product->id) return true;
        if ($coupon->brand_id && (int) $coupon->brand_id === (int) $product->brand_id) return true;
        if ($coupon->category_id && $coupon->subcategory_id) {
            return (int) $coupon->category_id === (int) $product->category_id
                && (int) $coupon->subcategory_id === (int) $product->subcategory_id;
        }
        if ($coupon->subcategory_id && (int) $coupon->subcategory_id === (int) $product->subcategory_id) return true;
        return $coupon->category_id && (int) $coupon->category_id === (int) $product->category_id;
    }

    private function rowValue($row, $product): float
    {
        return (int) $row->quantity * (float) ($product->discountPrice > 0 ? $product->discountPrice : $product->price);
    }

    private function snapshot($rows, $links): string
    {
        return hash('sha256', json_encode([
            $rows->sortBy('id')->values()->map(fn ($r) => [$r->id, $r->product_id, $r->quantity, $r->updated_at])->all(),
            $links->sortBy(fn ($l) => sprintf('%020d:%020d', $l->cart_item_id, $l->discount_id))->values()
                ->map(fn ($l) => [$l->cart_item_id, $l->discount_id])->all(),
        ], JSON_THROW_ON_ERROR));
    }

    private function paymentUsers(array $ids)
    {
        if (!$ids) return collect();
        $users=collect();
        if(Schema::hasTable('paypal_checkout_attempts')) $users=$users->merge(DB::table('paypal_checkout_attempts')->whereIn('user_id',$ids)
            ->whereIn('status',['creating','creation_uncertain','created','approved','capture_uncertain','captured','captured_pending_order'])->pluck('user_id'));
        if(Schema::hasTable('f19_credit_checkout_attempts')) $users=$users->merge(DB::table('f19_credit_checkout_attempts')->whereIn('user_id',$ids)
            ->whereIn('status',['awaiting','creating','approved','capturing','uncertain','paid_pending_order'])->pluck('user_id'));
        return $users->unique();
    }

    private function reason($user, $rows, $links, $discounts, $doctorTokens, $products, $paymentUsers): ?string
    {
        if (!$user || $rows->isEmpty()) return 'Carrello non disponibile.';
        if ($user->prescriber_id !== null && trim((string) $user->prescriber_id) !== '') return 'Carrello associato a un medico: modifica non disponibile.';
        if ($paymentUsers->contains($user->id)) return 'Pagamento in corso o da verificare.';
        $ids = $links->pluck('discount_id')->unique();
        if ($ids->count() > 1) return 'Carrello con coupon multipli: verifica prima sul sito.';
        foreach ($ids as $id) {
            if (!$this->manual($discounts->get($id), $doctorTokens)) return 'Coupon medico o non riconosciuto: modifica non disponibile.';
        }
        $cutoff = now()->subDays(7);
        foreach ($rows as $row) {
            $p = $products->get($row->product_id);
            if (!$p || $p->hidden || $p->category_hidden === null || $p->category_hidden || $row->quantity <= 0
                || !$row->updated_at || \Illuminate\Support\Carbon::parse($row->updated_at)->lt($cutoff)) {
                return 'Carrello con righe non attive o prodotti non pubblicati: modifica non disponibile.';
            }
        }
        return null;
    }

    private function products($rows)
    {
        return DB::table('products as p')->leftJoin('category as cat', 'cat.id', '=', 'p.category_id')
            ->whereIn('p.id', $rows->pluck('product_id')->unique()->all())
            ->select('p.id','p.price','p.discountPrice','p.hidden','p.brand_id','p.category_id','p.subcategory_id','cat.hidden as category_hidden')
            ->get()->keyBy('id');
    }

    public function report(array $ids): array
    {
        if (!$ids) return ['couponOptions' => collect(), 'cartCoupons' => []];
        $users = DB::table('users')->whereIn('id', $ids)->get(['id','prescriber_id'])->keyBy('id');
        $rows = DB::table('cart_items')->whereIn('user_id', $ids)->get(['id','user_id','product_id','quantity','updated_at']);
        $links = DB::table('cart_item_discount')->whereIn('cart_item_id', $rows->pluck('id')->all())->get(['cart_item_id','discount_id']);
        $doctors = DB::table('doctors')->pluck('token')->map(fn ($t) => mb_strtolower(trim((string) $t)));
        $discounts = DB::table('discount')->where('active', 1)->orWhereIn('id', $links->pluck('discount_id')->unique()->all())->get()->keyBy('id');
        $options = $discounts->filter(fn ($d) => $this->manual($d, $doctors) && $this->valid($d))->sortBy('name')->values();
        $products = $this->products($rows);
        $payments = $this->paymentUsers($ids);
        $grouped = $rows->groupBy('user_id');
        $linksByItem = $links->groupBy('cart_item_id');
        $state = [];
        foreach ($ids as $id) {
            $cart = $grouped->get($id, collect());
            $cartLinks = $cart->flatMap(fn ($r) => $linksByItem->get($r->id, collect()));
            $coupons = $cartLinks->pluck('discount_id')->unique()->values()->map(fn ($d) => $discounts->get($d))->filter()->values();
            $reason = $this->reason($users->get($id), $cart, $cartLinks, $discounts, $doctors, $products, $payments);
            $total = $cart->sum(fn ($r) => $products->has($r->product_id) ? $this->rowValue($r, $products->get($r->product_id)) : 0);
            $coupon = $coupons->first();
            $estimate = null;
            if (!$reason && $coupons->count() === 1 && $this->valid($coupon)
                && $cartLinks->pluck('cart_item_id')->unique()->count() === $cart->count()
                && $total >= (float) $coupon->minimum_purchase) {
                $eligible = $cart->filter(fn ($r) => $this->matches($coupon, $products->get($r->product_id)));
                if ($eligible->isNotEmpty()) {
                    $eligibleTotal = $eligible->sum(fn ($r) => $this->rowValue($r, $products->get($r->product_id)));
                    $estimate = min($total, (float) $coupon->fixDiscount > 0 ? (float) $coupon->fixDiscount : $eligibleTotal * (float) $coupon->percentage / 100);
                }
            }
            $state[$id] = [
                'coupons' => $coupons, 'unknown' => $cartLinks->pluck('discount_id')->unique()->count() > $coupons->count(),
                'reason' => $reason, 'snapshot' => $this->snapshot($cart, $cartLinks),
                'estimate' => $estimate, 'net' => $estimate === null ? null : max(0, $total - $estimate),
            ];
        }
        return ['couponOptions' => $options, 'cartCoupons' => $state];
    }

    public function apply(int $userId, int $couponId, string $snapshot): void
    {
        DB::transaction(function () use ($userId, $couponId, $snapshot) {
            $user = DB::table('users')->where('id', $userId)->where('role','user')->whereNull('deleted_at')->lockForUpdate()->first();
            if (!$user) $this->fail('Cliente non disponibile.');
            $rows = DB::table('cart_items')->where('user_id', $userId)->orderBy('id')->lockForUpdate()->get();
            $links = DB::table('cart_item_discount')->whereIn('cart_item_id', $rows->pluck('id')->all())->lockForUpdate()->get();
            if (!hash_equals($this->snapshot($rows, $links), $snapshot)) $this->fail('Il carrello è cambiato: controlla nuovamente i dati.');
            $discounts = DB::table('discount')->whereIn('id', $links->pluck('discount_id')->push($couponId)->unique()->all())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $doctors = DB::table('doctors')->pluck('token')->map(fn ($t) => mb_strtolower(trim((string) $t)));
            $products = $this->products($rows);
            $reason = $this->reason($user, $rows, $links, $discounts, $doctors, $products, $this->paymentUsers([$userId]));
            if ($reason) $this->fail($reason);
            $coupon = $discounts->get($couponId);
            if (!$this->manual($coupon, $doctors) || !$this->valid($coupon)) $this->fail('Coupon manuale non valido, scaduto o non disponibile.');
            $total = $rows->sum(fn ($r) => $this->rowValue($r, $products->get($r->product_id)));
            if ($total < (float) $coupon->minimum_purchase) $this->fail('Acquisto minimo non raggiunto.');
            if (!$rows->contains(fn ($r) => $this->matches($coupon, $products->get($r->product_id)))) $this->fail('Nessun prodotto compatibile con il coupon.');
            if ($coupon->max_use && DB::table('orders')->where('user_id', $userId)->where('coupon_id', $couponId)
                ->where('status','!=','cancelled')->count() >= (int) $coupon->max_use) $this->fail('Limite di utilizzo del coupon già raggiunto.');
            // Stesso modello del client: un coupon su tutte le righe; il checkout applica il perimetro.
            DB::table('cart_item_discount')->whereIn('cart_item_id', $rows->pluck('id')->all())->delete();
            DB::table('cart_item_discount')->insert($rows->map(fn ($r) => ['cart_item_id' => $r->id, 'discount_id' => $couponId])->all());
        }, 3);
    }
}
