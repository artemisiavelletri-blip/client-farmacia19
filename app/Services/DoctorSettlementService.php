<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DoctorSettlementService
{
    public const HEAD = 'doctor_commission_settlements';
    public const ROW = 'doctor_commission_settlement_orders';

    public static function cents($amount): int
    {
        return (int) round((float) $amount * 100);
    }

    public function active(Doctor $doctor): Collection
    {
        return DB::table(self::ROW.' as r')
            ->join(self::HEAD.' as s', 's.id', '=', 'r.settlement_id')
            ->where('s.doctor_id', $doctor->id)->whereNull('s.voided_at')
            ->selectRaw('r.order_id, SUM(r.amount) as amount, MAX(r.settlement_id) as settlement_id, MAX(s.paid_on) as paid_on, COUNT(*) as payment_count')
            ->groupBy('r.order_id')->get()->keyBy('order_id');
    }

    public function recalculatedOrderIds(Doctor $doctor): Collection
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable(DoctorRetroactiveService::TABLE)) return collect();
        return DB::table(DoctorRetroactiveService::TABLE)->where('doctor_id', $doctor->id)
            ->distinct()->pluck('order_id')->flip();
    }

    public function decorate(Doctor $doctor, Collection $orders): Collection
    {
        $active = $this->active($doctor);
        $authorized = $this->recalculatedOrderIds($doctor);
        return $orders->each(function ($order) use ($active, $authorized) {
            $order->commissionCents = self::cents($order->validProducts->sum('total_gain'));
            $order->settlement = $active->get($order->id);
            $order->paidCents = self::cents($order->settlement->amount ?? 0);
            $order->recalculated = $authorized->has($order->id);
            // Existing paid orders without an explicit recalculation stay frozen.
            $order->dueCents = $order->settlement && !$order->recalculated
                ? 0 : max(0, $order->commissionCents - $order->paidCents);
            $order->settlementStatus = $order->dueCents > 0 ? 'unpaid' : ($order->settlement ? 'paid' : 'zero');
        });
    }

    public function fingerprint(Collection $orders): string
    {
        $pairs = $orders->mapWithKeys(fn ($order) => [(string) $order->id => [(int) $order->commissionCents, (int) $order->paidCents, (int) $order->dueCents]])
            ->sortKeys()->all();
        return hash('sha256', json_encode($pairs, JSON_THROW_ON_ERROR));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['settlement' => $message]);
    }

    public function register(Doctor $doctor, array $data, ?string $actor): int
    {
        return DB::transaction(function () use ($doctor, $data, $actor) {
            // Serializza tutte le registrazioni e gli annullamenti del medico.
            $doctor = Doctor::whereKey($doctor->id)->lockForUpdate()->firstOrFail();
            $query = Order::query()->where('prescriber_id', $doctor->token)
                ->where('status', '!=', 'cancelled')
                ->whereHas('items', fn ($q) => $doctor->applyEligibleItems($q));
            if (!empty($data['from'])) $query->where('created_at', '>=', $data['from']);
            if (!empty($data['to'])) $query->where('created_at', '<', \Illuminate\Support\Carbon::parse($data['to'])->addDay()->toDateString());
            $selected = $data['order_ids'] ?? [];
            if ($data['mode'] === 'selected') $query->whereIn('id', $selected);
            $orders = $query->orderBy('id')->lockForUpdate()->get();
            // Blocca anche le righe che determinano gli importi.
            $orders->load(['items' => fn ($q) => $q->lockForUpdate(), 'items.product']);
            $orders->each(function ($order) use ($doctor) {
                $order->validProducts = $doctor->validProductsForOrder($order);
            });
            $orders = $this->decorate($doctor, $orders);
            $eligible = $orders->filter(fn ($order) => $order->settlementStatus === 'unpaid')->values();
            if ($data['mode'] === 'selected' && $eligible->count() !== count($selected)) {
                $this->fail('Una o più vendite non sono più liquidabili o risultano già pagate. Aggiornare la pagina.');
            }
            if ($data['mode'] === 'period' && !hash_equals($this->fingerprint($eligible), $data['fingerprint'] ?? '')) {
                $this->fail('Le vendite del periodo sono cambiate. Verificare nuovamente importi e selezione.');
            }
            $total = (int) $eligible->sum('dueCents');
            if (!$eligible->count() || $total <= 0 || $eligible->count() !== (int) $data['expected_count'] || $total !== (int) $data['expected_cents']) {
                $this->fail('La selezione o il totale sono cambiati. Ricaricare la pagina prima di registrare il pagamento.');
            }
            if ($eligible->contains(fn ($order) => $order->created_at->toDateString() > $data['paid_on'])) {
                $this->fail('La data del pagamento non può precedere una delle vendite selezionate.');
            }
            // Controllo trasversale: un ordine già liquidato da altro medico
            // (eventuale riattribuzione anomala) non deve essere pagato una seconda volta.
            foreach ($eligible->pluck('id')->chunk(250) as $ids) {
                if (DB::table(self::ROW.' as r')->join(self::HEAD.' as s','s.id','=','r.settlement_id')
                    ->whereNull('s.voided_at')->where('s.doctor_id','!=',$doctor->id)->whereIn('r.order_id',$ids->all())->exists()) {
                    $this->fail('Una vendita risulta già presente in una liquidazione attiva. Controllare lo storico.');
                }
            }
            $now = now();
            $id = DB::table(self::HEAD)->insertGetId([
                'doctor_id' => $doctor->id, 'paid_on' => $data['paid_on'],
                'notes' => $data['notes'] ?? null, 'total' => number_format($total / 100, 2, '.', ''),
                'created_by' => $actor, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $rows = $eligible->map(fn ($order) => [
                'settlement_id' => $id, 'order_id' => $order->id,
                'active_order_id' => $order->settlement ? null : $order->id, 'order_number' => (string) $order->order_number,
                'amount' => number_format($order->dueCents / 100, 2, '.', ''),
            ]);
            foreach ($rows->chunk(250) as $chunk) DB::table(self::ROW)->insert($chunk->all());
            return $id;
        }, 3);
    }

    public function void(Doctor $doctor, int $id, ?string $actor): void
    {
        DB::transaction(function () use ($doctor, $id, $actor) {
            Doctor::whereKey($doctor->id)->lockForUpdate()->firstOrFail();
            $settlement = DB::table(self::HEAD)->where('id', $id)->where('doctor_id', $doctor->id)->lockForUpdate()->first();
            abort_unless($settlement, 404);
            if ($settlement->voided_at !== null) $this->fail('Questa liquidazione è già stata annullata.');
            $now = now();
            DB::table(self::ROW)->where('settlement_id', $id)->update(['active_order_id' => null]);
            DB::table(self::HEAD)->where('id', $id)->update([
                'voided_at' => $now, 'voided_by' => $actor, 'updated_at' => $now,
            ]);
        }, 3);
    }

    public function history(Doctor $doctor)
    {
        return DB::table(self::HEAD)->where('doctor_id', $doctor->id)
            ->orderByDesc('paid_on')->orderByDesc('id')->paginate(15);
    }

    public function historyRows(Collection $ids): Collection
    {
        return DB::table(self::ROW.' as r')
            ->leftJoin('orders as o', 'o.id', '=', 'r.order_id')
            ->whereIn('r.settlement_id', $ids->all())
            ->select('r.*', 'o.status as current_status', 'o.id as existing_order_id')
            ->orderBy('r.id')->get()->groupBy('settlement_id');
    }
}
