<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DoctorRetroactiveService
{
    public const TABLE = 'doctor_commission_recalculations';

    private function cents($amount): int
    {
        return DoctorSettlementService::cents($amount);
    }

    // Only use recorded gross amounts. The stored eligible snapshot has precedence.
    private function gross($item): ?int
    {
        if ($item->subtotal === null || $item->vat_amount === null || $item->price === null) return null;
        $amount = $this->cents((float)$item->subtotal + (float)$item->vat_amount);
        $price = $this->cents((float)$item->price * (int)$item->quantity);
        return $amount >= 0 && abs($amount - $price) <= 2 ? $amount : null;
    }

    private function net($order, $item): ?array
    {
        if ($item->doctor_eligible && $item->doctor_net_amount !== null) {
            if ((float)$item->doctor_net_amount < 0) return null;
            return ['net' => (float)$item->doctor_net_amount, 'source' => 'snapshot'];
        }
        $gross = $this->gross($item);
        if ($gross === null) return null;
        $coupon = $this->cents($order->couponDiscount ?? 0);
        // A coupon present without a saved amount is not safely reconstructible.
        if ($order->coupon_id && $order->couponDiscount === null) return null;
        if ($coupon === 0) return ['net' => $gross / 100, 'source' => 'gross_no_coupon'];
        if ($coupon < 0) return null;
        $allocated = 0;
        $unknown = 0;
        foreach ($order->items as $line) {
            $g = $this->gross($line);
            if ($g === null) return null;
            if ($line->doctor_eligible && $line->doctor_net_amount !== null) {
                $n = $this->cents($line->doctor_net_amount);
                if ($n < 0 || $n > $g + 1) return null;
                $allocated += max(0, $g - $n);
            } else {
                $unknown++;
            }
        }
        $remaining = $coupon - $allocated;
        if ($remaining < 0 || ($remaining > $gross && $unknown === 1)) return null;
        if ($remaining === 0) return ['net' => $gross / 100, 'source' => 'coupon_reconciled'];
        if ($unknown === 1) return ['net' => ($gross - $remaining) / 100, 'source' => 'coupon_remainder'];
        return null;
    }

    private function matches($item, array $data): bool
    {
        return match ($data['scope']) {
            'all' => true,
            'product' => (int)$item->product_id === (int)$data['product_id'],
            'brand' => $item->product && (int)$item->product->brand_id === (int)$data['brand_id'],
            default => false,
        };
    }

    public function preview(Doctor $doctor, array $data, bool $lock = false): array
    {
        $service = app(DoctorSettlementService::class);
        $active = $service->active($doctor);
        $query = Order::query()->where('prescriber_id', $doctor->token)
            ->where('status', '!=', 'cancelled')
            ->where('created_at', '>=', $data['from'])
            ->where('created_at', '<', Carbon::parse($data['to'])->addDay()->toDateString())
            ->orderBy('id');
        if ($lock) $query->lockForUpdate();
        $orders = $query->limit(2001)->get();
        if ($orders->count() > 2000) throw ValidationException::withMessages(['from'=>'Selezionare un intervallo più breve (massimo 2000 ordini).']);
        $orders->load(['items' => fn ($q) => $lock ? $q->orderBy('id')->lockForUpdate() : $q->orderBy('id'), 'items.product']);
        $doctor->loadMissing(['products','brands']);
        $authorized = $service->recalculatedOrderIds($doctor);
        // Any active payment belonging to a different doctor is an attribution conflict.
        $foreign = DB::table(DoctorSettlementService::ROW.' as r')
            ->join(DoctorSettlementService::HEAD.' as s','s.id','=','r.settlement_id')
            ->whereNull('s.voided_at')->where('s.doctor_id','!=',$doctor->id)
            ->whereIn('r.order_id',$orders->pluck('id'))->distinct()->pluck('r.order_id')->flip();
        $rows = []; $skipped = []; $summary = ['net'=>0,'old'=>0,'new'=>0,'paid'=>0,'old_due'=>0,'new_due'=>0,'orders'=>0];
        $rate = round((float)$data['rate'], 2);
        foreach ($orders as $order) {
            $paid = $this->cents($active->get($order->id)->amount ?? 0);
            if ($paid > 0 && $data['payments'] === 'unpaid') continue;
            $matched = $order->items->filter(fn ($item) => $this->matches($item,$data));
            if ($data['scope'] === 'brand') {
                foreach ($order->items->filter(fn ($i) => !$i->product) as $missing) {
                    $skipped[] = ['order'=>$order->order_number,'product'=>$missing->product_name,'reason'=>'Brand storico non verificabile: prodotto non disponibile'];
                }
            }
            if ($matched->isEmpty()) continue;
            $oldTotal = (int)$order->items->sum(fn ($i) => $this->cents($doctor->gainForItem($i)));
            if ($foreign->has($order->id) || ($paid > 0 && !$authorized->has($order->id) && $oldTotal !== $paid)) {
                $skipped[]=['order'=>$order->order_number,'product'=>'—','reason'=>'Liquidazione precedente incongruente: verificare lo storico'];
                continue;
            }
            $changes = []; $delta = 0;
            foreach ($matched as $item) {
                $net = $this->net($order,$item);
                if ($net === null) {
                    $skipped[]=['order'=>$order->order_number,'product'=>$item->product_name,'reason'=>'Netto dopo sconti non ricostruibile con certezza'];
                    continue;
                }
                $old = $this->cents($doctor->gainForItem($item));
                $new = $this->cents(round($net['net'] * $rate / 100, 2));
                if ($item->doctor_eligible && (float)$item->doctor_commission_rate === $rate && $old === $new) continue;
                $changes[] = ['order_id'=>$order->id,'order_item_id'=>$item->id,'order_number'=>(string)$order->order_number,
                    'product_name'=>mb_substr((string)($item->product_name ?? $item->product?->name ?? 'Prodotto'),0,255),
                    'old_eligible'=>$item->doctor_eligible,'old_rate'=>$item->doctor_commission_rate,'old_net'=>$item->doctor_net_amount,
                    'new_rate'=>$rate,'new_net'=>$net['net'],'old_cents'=>$old,'new_cents'=>$new,'net_source'=>$net['source']];
                $delta += $new-$old;
            }
            if (!$changes) continue;
            if ($oldTotal+$delta < $paid) {
                $skipped[]=['order'=>$order->order_number,'product'=>'—','reason'=>'Nuovo importo inferiore al già pagato: rettifica manuale necessaria'];
                continue;
            }
            $summary['orders']++;
            $summary['paid'] += $paid;
            $summary['old_due'] += max(0,$oldTotal-$paid);
            $summary['new_due'] += max(0,$oldTotal+$delta-$paid);
            foreach ($changes as $change) {
                $summary['net'] += $this->cents($change['new_net']);
                $summary['old'] += $change['old_cents'];
                $summary['new'] += $change['new_cents'];
                $rows[]=$change;
            }
        }
        // Recompute under lock on confirmation, never trust submitted amounts.
        $fingerprint=hash('sha256',json_encode([$doctor->id,$data,$rows,$summary,$skipped],JSON_THROW_ON_ERROR));
        return compact('rows','summary','skipped','fingerprint');
    }

    public function apply(Doctor $doctor, array $data, string $fingerprint, string $actor): int
    {
        return DB::transaction(function () use ($doctor,$data,$fingerprint,$actor) {
            $doctor=Doctor::whereKey($doctor->id)->lockForUpdate()->firstOrFail();
            $preview=$this->preview($doctor,$data,true);
            if (!$preview['rows'] || !hash_equals($preview['fingerprint'],$fingerprint))
                throw ValidationException::withMessages(['retroactive'=>'Il conteggio è cambiato. Generare una nuova anteprima.']);
            $batch=(string)Str::uuid();
            foreach ($preview['rows'] as $row) {
                DB::table(self::TABLE)->insert($row+['batch_id'=>$batch,'doctor_id'=>$doctor->id,
                    'scope'=>$data['scope'],'scope_id'=>$data[$data['scope'].'_id'] ?? null,
                    'period_from'=>$data['from'],'period_to'=>$data['to'],'actor'=>$actor,'created_at'=>now()]);
                // Only commission metadata; order/payment/product prices are untouched.
                DB::table('order_items')->where('id',$row['order_item_id'])->update([
                    'doctor_eligible'=>true,'doctor_commission_rate'=>$row['new_rate'],'doctor_net_amount'=>$row['new_net'],
                ]);
            }
            return count($preview['rows']);
        },3);
    }
}
