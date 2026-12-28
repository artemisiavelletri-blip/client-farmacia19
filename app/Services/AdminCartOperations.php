<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminCartOperations
{
    public function allowed(Request $request): bool
    {
        $user = $request->user();
        if (!config('f19-cart-operations.enabled', false) || !$user || $user->role !== 'admin' || $user->deleted_at !== null) {
            return false;
        }

        // Recheck the live database rather than relying solely on the session.
        $admins = DB::table('users')->where('role', 'admin')->whereNull('deleted_at');
        $configured = (string) config('f19-cart-operations.operator_id', '');
        if ($configured !== '') {
            return ctype_digit($configured) && (int) $configured > 0
                && (int) $user->id === (int) $configured
                && $admins->where('id', $user->id)->exists();
        }
        $ids = $admins->limit(2)->pluck('id');
        return $ids->count() === 1 && (int) $ids->first() === (int) $user->id;
    }

    public function report(Request $request, string $search, int $perPage, int $page): array
    {
        // Defense in depth: no cart query before authorization.
        abort_unless($this->allowed($request), 403);

        $cutoff = now()->subDays(7);
        $price = 'CASE WHEN p.discountPrice > 0 THEN p.discountPrice ELSE p.price END';
        $base = DB::table('cart_items as c')
            ->join('users as u', 'u.id', '=', 'c.user_id')
            ->join('products as p', 'p.id', '=', 'c.product_id')
            ->where('u.role', 'user')->whereNull('u.deleted_at')
            ->where('c.quantity', '>', 0)->where('c.updated_at', '>=', $cutoff);

        $filtered = clone $base;
        if ($search !== '') {
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
            $filtered->where(function ($q) use ($like) {
                $q->whereRaw("CONCAT_WS(' ', u.name, u.surname) LIKE ? ESCAPE '!'", [$like])
                  ->orWhereRaw("CONCAT_WS(' ', u.surname, u.name) LIKE ? ESCAPE '!'", [$like]);
            });
        }

        $carts = (clone $filtered)
            ->selectRaw("u.id AS customer_id, u.name, u.surname, COUNT(DISTINCT c.product_id) AS products, SUM(c.quantity) AS units, MAX(c.updated_at) AS last_updated, COALESCE(SUM(($price) * c.quantity), 0) AS estimated_total")
            ->groupBy('u.id', 'u.name', 'u.surname')
            ->orderByDesc('last_updated')->orderBy('u.id')
            ->paginate($perPage, ['*'], 'page', $page);

        if ($page > $carts->lastPage()) {
            $carts = (clone $filtered)
                ->selectRaw("u.id AS customer_id, u.name, u.surname, COUNT(DISTINCT c.product_id) AS products, SUM(c.quantity) AS units, MAX(c.updated_at) AS last_updated, COALESCE(SUM(($price) * c.quantity), 0) AS estimated_total")
                ->groupBy('u.id', 'u.name', 'u.surname')
                ->orderByDesc('last_updated')->orderBy('u.id')
                ->paginate($perPage, ['*'], 'page', $carts->lastPage());
        }

        $visibleIds = $carts->getCollection()->pluck('customer_id')->all();
        $items = collect();
        if ($visibleIds !== []) {
            // Single batched read for the page; no customer detail in query strings or exports.
            $items = (clone $base)->whereIn('c.user_id', $visibleIds)
                ->selectRaw("c.user_id, p.id, p.name, p.minsan, p.ean, SUM(c.quantity) AS quantity, ($price) AS unit_price, SUM(($price) * c.quantity) AS line_total")
                ->groupBy('c.user_id','p.id','p.name','p.minsan','p.ean','p.discountPrice','p.price')
                ->orderBy('p.name')->orderBy('p.id')->get()->groupBy('user_id');
        }

        return compact('carts', 'items', 'search', 'perPage') + app(AdminCartCoupons::class)->report($visibleIds);
    }
}
