<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class PublicOfferCatalog
{
    public function render(Request $request, string $type)
    {
        $offers = $type === 'offerts';
        $base = Product::query();
        $effective = 'CASE WHEN products.discountPrice > 0 AND products.discountPrice < products.price THEN products.discountPrice ELSE products.price END';
        $discount = '(100 * (products.price - products.discountPrice) / NULLIF(products.price, 0))';

        if ($offers) {
            // Mantiene le condizioni originali della pagina Offerte.
            $base->where('products.discountPrice', '>', 0)
                ->where('products.stock', '>', 0)
                ->whereColumn('products.discountPrice', '<', 'products.price');
        } else {
            $base->where('products.new', 1);
        }

        $categories = Category::whereIn('id', (clone $base)->reorder()->select('products.category_id'))
            ->orderBy('name')->get(['id', 'token', 'name']);
        $query = clone $base;
        $categoryToken = $request->query('category', '');
        $categoryToken = is_string($categoryToken) ? $categoryToken : '';
        $categoryModel = $categories->firstWhere('token', $categoryToken);
        if ($categoryModel) {
            $query->where('products.category_id', $categoryModel->id);
        } else {
            $categoryToken = '';
        }

        $search = $request->query('search', '');
        $search = is_string($search) ? trim(mb_substr($search, 0, 160)) : '';
        $search = preg_replace('/\s+/u', ' ', $search) ?? '';
        if ($search !== '') {
            // Ricerca locale a queste due pagine; la ricerca globale Meilisearch resta invariata.
            foreach (explode(' ', $search) as $word) {
                $query->where(function ($q) use ($word) {
                    $q->where('products.name', 'like', '%' . $word . '%')
                        ->orWhere('products.ean', $word)
                        ->orWhere('products.minsan', $word)
                        ->orWhereHas('productGroup', function ($group) use ($word) {
                            $group->where('name', 'like', '%' . $word . '%');
                        });
                });
            }
        }

        $minDiscount = $request->query('min_discount', '0');
        $minDiscount = $offers && is_string($minDiscount) && in_array($minDiscount, ['20','30','50'], true) ? (int) $minDiscount : 0;
        if ($minDiscount > 0) {
            $query->whereRaw("$discount >= ?", [$minDiscount]);
        }
        $available = $request->query('available') === '1';
        if ($available) {
            $query->where('products.stock', '>', 0);
        }

        // Stesso raggruppamento del metodo shop_search originale, dopo i filtri.
        $representativeIds = (clone $query)->reorder()
            ->selectRaw('MIN(products.id) AS id')
            ->groupByRaw('products.product_group_id, CASE WHEN products.product_group_id IS NULL THEN products.id ELSE NULL END');
        $productsQuery = Product::query()->whereIn('products.id', $representativeIds->toBase())
            ->with('productGroup.products');

        $defaultSort = $offers ? 'discount_desc' : 'newest';
        $sort = $request->query('sort', $defaultSort);
        $allowedSorts = ['newest', 'price_asc', 'price_desc', 'name_asc'];
        if ($offers) $allowedSorts[] = 'discount_desc';
        $sort = is_string($sort) && in_array($sort, $allowedSorts, true) ? $sort : $defaultSort;
        switch ($sort) {
            case 'discount_desc': $productsQuery->orderByRaw("$discount DESC"); break;
            case 'price_asc': $productsQuery->orderByRaw("$effective ASC"); break;
            case 'price_desc': $productsQuery->orderByRaw("$effective DESC"); break;
            case 'name_asc': $productsQuery->orderBy('products.name'); break;
            default: $productsQuery->orderByDesc('products.created_at'); break;
        }
        $products = $productsQuery->orderByDesc('products.id')->paginate(12)->onEachSide(0)->appends(array_filter([
            'category' => $categoryToken, 'search' => $search, 'sort' => $sort,
            'min_discount' => $minDiscount ?: null, 'available' => $available ? '1' : null,
        ], static fn($value) => $value !== null && $value !== ''));

        return view('products.shop-offers-news', compact('products', 'categories', 'categoryToken', 'search', 'sort', 'offers', 'minDiscount', 'available') + ['category' => $categoryModel?->name, 'tag' => null, 'type_message' => $offers ? 'Prodotti in promozione' : 'Novità']);
    }
}
