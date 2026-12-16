<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Doctor extends Model
{
    use HasFactory;

    protected $table = 'doctors';
    protected $fillable = ['name', 'surname', 'token', 'percentage', 'commission_all_products'];
    protected $casts = ['commission_all_products' => 'boolean', 'percentage' => 'float'];

    // Solo associazioni esplicite; non materializzare qui i prodotti dei brand.
    public function products()
    {
        return $this->belongsToMany(Product::class)->withPivot('commission_rate')->withTimestamps();
    }

    public function brands()
    {
        return $this->belongsToMany(Brand::class)->withPivot('commission_rate')->withTimestamps();
    }

    public function managedCoupon()
    {
        return $this->hasOne(Promotion::class);
    }

    public function eligibleProductsQuery()
    {
        return $this->applyProductScope(Product::query());
    }

    public function applyProductScope($query)
    {
        if ($this->commission_all_products) return $query;

        return $query->where(function ($q) {
            $q->whereIn('products.id', function ($sub) {
                $sub->select('product_id')->from('doctor_product')->where('doctor_id', $this->id);
            })->orWhereIn('products.brand_id', function ($sub) {
                $sub->select('brand_id')->from('brand_doctor')->where('doctor_id', $this->id);
            });
        });
    }

    public function isProductEligible(Product $product): bool
    {
        if ($this->commission_all_products) return true;
        return $this->eligibleProductsQuery()->whereKey($product->id)->exists();
    }

    /** Null = non associato; zero = commissione esplicitamente azzerata.
     * Le associazioni esplicite restano valide anche in modalità tutto il catalogo.
     */
    public function commissionRateForProduct(Product $product): ?float
    {
        $this->loadMissing(['products', 'brands']);
        $specific = $this->products->find($product->id);
        $brand = $product->brand_id === null ? null : $this->brands->find($product->brand_id);
        if (!$this->commission_all_products && !$specific && !$brand) return null;

        return (float) ($specific?->pivot?->commission_rate
            ?? $brand?->pivot?->commission_rate
            ?? $this->percentage);
    }

    /** Per le vendite, prevale la fotografia salvata nell'ordine. */
    public function applyEligibleItems($query)
    {
        return $query->where(function ($q) {
            $q->where('order_items.doctor_eligible', true)
                ->orWhere(function ($legacy) {
                    $legacy->whereNull('order_items.doctor_eligible')
                        ->whereHas('product', fn ($p) => $this->applyProductScope($p));
                });
        });
    }

    private function orderQuery(string $type = 'tot')
    {
        return Order::query()
            ->with(['items.product'])
            ->where('prescriber_id', $this->token)
            ->where('status', '!=', 'cancelled')
            ->whereHas('items', fn ($q) => $this->applyEligibleItems($q))
            ->when($type === 'day', fn ($q) => $q->whereDate('created_at', Carbon::today()))
            ->when($type === 'week', fn ($q) => $q->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]))
            ->when($type === 'month', fn ($q) => $q->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year))
            ->when($type === 'year', fn ($q) => $q->whereYear('created_at', now()->year));
    }

    /** Il checkout deve passare il totale riga reale, netto di tutti gli sconti, IVA inclusa come oggi. */
    public function snapshotForProduct(Product $product, float $netLineAmount): array
    {
        $rate = $this->commissionRateForProduct($product);
        $eligible = $rate !== null;
        return [
            'doctor_eligible' => $eligible,
            'doctor_commission_rate' => $rate ?? 0,
            'doctor_net_amount' => $eligible ? round(max(0, $netLineAmount), 2) : 0,
        ];
    }

    public function commissionDataForItem($item): ?array
    {
        if ($item->doctor_eligible !== null) {
            if (!$item->doctor_eligible) return null;
            return [
                'percentage' => (float) $item->doctor_commission_rate,
                'net_amount' => (float) $item->doctor_net_amount,
            ];
        }
        if (!$item->product || !$this->isProductEligible($item->product)) return null;
        // Compatibilità con ordini legacy privi di snapshot; il nuovo checkout deve sempre valorizzarlo.
        return [
            'percentage' => (float) $this->percentage,
            'net_amount' => (float) $item->price * (int) $item->quantity * 0.90,
        ];
    }

    public function gainForItem($item): float
    {
        $commission = $this->commissionDataForItem($item);
        return $commission ? round($commission['net_amount'] * $commission['percentage'] / 100, 2) : 0.0;
    }

    public function validProductsForOrder($order): Collection
    {
        return $order->items->map(function ($item) use ($order) {
            $commission = $this->commissionDataForItem($item);
            if ($commission === null) return null;
            $quantity = (int) $item->quantity;
            return [
                'order_id' => $order->id,
                'product_name' => $item->product_name ?? $item->product?->name ?? 'Prodotto non disponibile',
                'quantity' => $quantity,
                'price' => (float) $item->price,
                'discounted_price' => $quantity > 0 ? round($commission['net_amount'] / $quantity, 2) : 0,
                'percentage' => $commission['percentage'],
                'total_gain' => round($commission['net_amount'] * $commission['percentage'] / 100, 2),
            ];
        })->filter()->values();
    }

    public function prescriberOrders(int $perPage = 10, string $type = 'tot'): LengthAwarePaginator
    {
        return $this->orderQuery($type)->orderByDesc('created_at')->paginate($perPage)->through(function ($order) {
            $order->validProducts = $this->validProductsForOrder($order);
            return $order;
        });
    }

    public function prescriberOrdersNoPage(string $type = 'tot')
    {
        return $this->orderQuery($type)->orderByDesc('created_at')->get()->map(function ($order) {
            $order->validProducts = $this->validProductsForOrder($order);
            return $order;
        });
    }

    public function totalCommission(string $type = 'tot'): float
    {
        return (float) $this->orderQuery($type)->get()->sum(fn ($order) => $this->validProductsForOrder($order)->sum('total_gain'));
    }

    public function productSalesQuery(Product $product, string $period = 'all')
    {
        $query = OrderItem::query()->where('order_items.product_id', $product->id)
            ->whereHas('order', function ($q) use ($period) {
                $q->where('prescriber_id', $this->token)->where('status', '!=', 'cancelled')
                    ->when($period === 'day', fn ($o) => $o->whereDate('created_at', today()))
                    ->when($period === 'week', fn ($o) => $o->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]))
                    ->when($period === 'month', fn ($o) => $o->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year))
                    ->when($period === 'year', fn ($o) => $o->whereYear('created_at', now()->year));
            });
        return $this->applyEligibleItems($query);
    }
}
