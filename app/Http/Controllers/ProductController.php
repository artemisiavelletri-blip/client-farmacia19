<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use Carbon\Carbon;

use App\Models\Tag;
use App\Models\Brand;
use App\Models\Product;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\Promotion;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Doctor;
use App\Services\PublicProductSearch;

class ProductController extends Controller
{
    public function shop_grid_category(Request $request, $token)
    {
        $category = Category::where('token', $token)->firstOrFail();
        $subcategory = $category->subCategories()->orderBy('name')->get();
        $search = null;
        $isFootwear = mb_strtolower($category->name) === 'calzature';

        $categoryQuery = Product::where('category_id', $category->id);
        $query = clone $categoryQuery;

        if (request('sub_category')) {
            $query->where('subcategory_id', request('sub_category'));
        }

        if (request('search')) {
            $query->where(function ($q) {
                $q->where('name', 'LIKE', '%' . request('search') . '%')
                    ->orWhereHas('productGroup', function ($group) {
                        $group->where('name', 'LIKE', '%' . request('search') . '%');
                    });
            });
            $search = request('search');
        }

        if (request()->filled('brands')) {
            $query->whereIn('brand_id', request('brands'));
        }

        // F19 catalogo: prezzo effettivo mostrato nella scheda, prima del raggruppamento.
        $effectivePrice = 'CASE WHEN products.discountPrice > 0 AND products.discountPrice < products.price THEN products.discountPrice ELSE products.price END';
        $parsePrice = static function ($value) {
            if (!is_scalar($value)) {
                return null;
            }
            $value = str_replace(',', '.', trim((string) $value));
            return $value !== '' && is_numeric($value) && (float) $value >= 0 && (float) $value <= 999999
                ? round((float) $value, 2)
                : null;
        };
        $minPrice = $parsePrice($request->query('min_price'));
        $maxPrice = $parsePrice($request->query('max_price'));
        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
        }
        if ($minPrice !== null) {
            $query->whereRaw("($effectivePrice) >= ?", [$minPrice]);
        }
        if ($maxPrice !== null) {
            $query->whereRaw("($effectivePrice) <= ?", [$maxPrice]);
        }
        if ($request->query('available') === '1') {
            $query->where('products.stock', '>', 0);
        }

        if ($isFootwear) {
            $query = $this->groupFootwearProducts($query);
        }

        switch ($request->query('sort', 'default')) {
            case 'price_asc':
                $query->orderByRaw("$effectivePrice ASC")->orderBy('products.id');
                break;
            case 'price_desc':
                $query->orderByRaw("$effectivePrice DESC")->orderBy('products.id');
                break;
            case 'newest':
                $query->orderByDesc('products.created_at')->orderByDesc('products.id');
                break;
            case 'name_asc':
                $query->orderBy('products.name')->orderBy('products.id');
                break;
            default:
                // Mantiene l'ordinamento precedente (nessuna clausola aggiunta).
                break;
        }

        $products = $query->with('productGroup')
            ->paginate(12)->onEachSide(0)
            ->appends($request->except(['_partial', 'page']));

        $viewData = [
            'category' => $category,
            'subcategory' => $subcategory,
            'products' => $products,
            'search' => $search,
        ];

        // La sidebar mostra i conteggi della categoria intera, indipendenti
        // dai filtri AJAX. Per le calzature conta una scheda per gruppo.
        // COUNT(DISTINCT ...) ignora i NULL; COUNT(CASE ...) conta i singoli.
        $countExpression = $isFootwear
            ? 'COUNT(DISTINCT products.product_group_id) + COUNT(CASE WHEN products.product_group_id IS NULL THEN 1 END)'
            : 'COUNT(*)';

        $viewData['categoryProductCount'] = (int) (clone $categoryQuery)
            ->reorder()
            ->selectRaw($countExpression . ' AS product_count')
            ->toBase()
            ->first()->product_count;

        $viewData['subcategoryCounts'] = (clone $categoryQuery)
            ->reorder()
            ->whereNotNull('products.subcategory_id')
            ->select('products.subcategory_id')
            ->selectRaw($countExpression . ' AS product_count')
            ->groupBy('products.subcategory_id')
            ->pluck('product_count', 'subcategory_id');

        $viewData['brandCounts'] = (clone $categoryQuery)
            ->reorder()
            ->whereNotNull('products.brand_id')
            ->select('products.brand_id')
            ->selectRaw($countExpression . ' AS product_count')
            ->groupBy('products.brand_id')
            ->pluck('product_count', 'brand_id');

        $viewData['categoryBrands'] = Brand::whereIn('id', $viewData['brandCounts']->keys())
            ->orderBy('name')
            ->get();

        // La Blade richiede espressamente il frammento HTML e questo header.
        if ($request->query('_partial') === '1') {
            return response()->view('products.partials', $viewData)
                ->header('X-Farmacia19-Partial', 'products')
                ->header('X-Farmacia19-Total', (string) $products->total());
        }

        return view('products.shop-grid', $viewData);
    }

    public function shop_single(Request $request, $id)
    {

        $product = Product::where('ean', $id)
            ->orWhere('minsan', $id)
            ->firstOrFail();
        $tags = $product->tags()->get();

        $relatedProducts = $product->relatedProducts(4);

        $product->load('productGroup');

        $variants = collect();

        if ($product->product_group_id) {
            $variants = Product::where('product_group_id', $product->product_group_id)
                ->orderBy('variant_color')
                ->orderBy('variant_size')
                ->get();
        }

        // F19: conteggio aggregato, senza associare la consultazione a utente o sessione.
        // F19_ANALYTICS: conteggio asincrono con consenso, nessuna scrittura in questa richiesta.



        return view('products.shop-single', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'tags' => $tags,
            'variants' => $variants,
        ]);
    }

    public function shop_search($type = null)
    {
        // F19 offerte e novità: pagina dedicata.
        if (in_array($type, ['offerts', 'new'], true)) {
            return app(\App\Services\PublicOfferCatalog::class)->render(request(), $type);
        }

        $rawSearch = request('search', '');
        $search = is_string($rawSearch) ? trim(mb_substr($rawSearch, 0, 160)) : '';
        $search = preg_replace('/\s+/u', ' ', $search) ?? '';
        // Mantiene il testo originariamente digitato anche quando il filtro
        // brand imposta il titolo della pagina al nome del brand.
        $searchTerm = $search;
        $searchFilters = [];

        $query = Product::query();

        /*
        |--------------------------------------------------------------------------
        | FILTRO CATEGORIA
        |--------------------------------------------------------------------------
        */

        $category = null;

        if (request('category')) {

            $categoryModel = Category::where(
                'token',
                request('category')
            )->first();

            if ($categoryModel) {

                $query->where(
                    'products.category_id',
                    $categoryModel->id
                );

                $category = $categoryModel->name;
                $searchFilters['category_id'] = $categoryModel->id;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | FILTRO BRAND
        |--------------------------------------------------------------------------
        */

        if (request('brand')) {

            $query->where(
                'products.brand_id',
                request('brand')
            );

            $brand = Brand::find(request('brand'));

            if ($brand) {
                $search = $brand->name;
                $searchFilters['brand_id'] = $brand->id;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | FILTRO TAG
        |--------------------------------------------------------------------------
        */

        $tag = null;

        if (request('tag')) {

            $tagModel = Tag::where(
                'slug',
                request('tag')
            )->first();

            if ($tagModel) {

                $query->whereHas('tags', function ($q) use ($tagModel) {
                    $q->where('tags.id', $tagModel->id);
                });

                $tag = $tagModel->name;
                $searchFilters['tag_ids'] = $tagModel->id;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | OFFERTE E NOVITÀ
        |--------------------------------------------------------------------------
        */

        $type_message = null;

        if ($type === 'offerts') {

            $query
                ->where('products.discountPrice', '>', 0)
                ->where('products.stock', '>', 0)
                ->whereColumn('products.discountPrice', '<', 'products.price');

            $type_message = 'Prodotti in Promozione';
        }

        if ($type === 'new') {

            $query->where('products.new', 1);

            $type_message = 'Novità';
        }

        /*
        |--------------------------------------------------------------------------
        | RAGGRUPPAMENTO PRODOTTI
        |--------------------------------------------------------------------------
        |
        | Se più varianti appartengono allo stesso gruppo,
        | mostriamo soltanto la prima variante che soddisfa
        | ricerca e filtri.
        |
        | I prodotti senza gruppo rimangono tutti.
        |
        | La Blade utilizza automaticamente nome e immagine
        | del ProductGroup.
        |
        */

        if ($searchTerm !== '') {
            $products = app(PublicProductSearch::class)->paginate($query, $searchTerm, 12, $searchFilters);
        } else {
            // Le pagine senza testo (brand, offerte, novità) conservano
            // il comportamento e l'ordinamento precedenti.
            $representativeIds = (clone $query)->reorder()
                ->selectRaw('MIN(products.id) AS id')
                ->groupByRaw('products.product_group_id, CASE WHEN products.product_group_id IS NULL THEN products.id ELSE NULL END');

            $products = Product::query()
                ->whereIn('products.id', $representativeIds->toBase())
                ->with('productGroup.products')
                ->orderBy('products.id')
                ->paginate(12)
                ->withQueryString();
        }

        /*
        |--------------------------------------------------------------------------
        | VIEW
        |--------------------------------------------------------------------------
        */

        return view('products.shop-search', [
            'products' => $products,
            'search' => $search,
            'category' => $category,
            'tag' => $tag,
            'type_message' => $type_message,
        ]);
    }

    /**
     * Mostra un solo prodotto per gruppo, scegliendolo tra quelli che
     * soddisfano TUTTI i filtri già applicati (anche EAN e promozioni).
     * I prodotti senza gruppo rimangono singoli.
     */
    private function groupFootwearProducts($query)
    {
        // Mantiene la ricerca originale prima del raggruppamento
        $matchingProducts = clone $query;

        $matchingIds = $matchingProducts
            ->reorder()
            ->select('products.id');

        return $query->where(function ($q) use ($matchingIds) {

            // Prodotti senza gruppo: sempre visibili
            $q->whereNull('products.product_group_id')

              // Prodotti con gruppo: mostra soltanto
              // il primo prodotto che soddisfa la ricerca
              ->orWhere('products.id', '=', function ($subquery) use ($matchingIds) {

                  $subquery->from('products as grouped')
                      ->selectRaw('MIN(grouped.id)')
                      ->whereColumn(
                          'grouped.product_group_id',
                          'products.product_group_id'
                      )
                      ->whereIn('grouped.id', $matchingIds);
              });
        });
    }

    public function addCoupon(Request $request)
    {
        if (!$request->filled('coupon')) {
            return;
        }

        $code = trim($request->coupon);
        $user = auth()->user();

        

        $today = Carbon::today();

        $promotion = Promotion::where('name', strtolower($code))
            ->where('active', 1)
            ->where(function ($query) use ($today) {
                $query->whereNull('start_date')
                    ->orWhere('start_date', '<=', $today);
            })
            ->where(function ($query) use ($today) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', $today);
            })
            ->first();

        if (!$promotion) {
            return;
        }

        if (
            $promotion->max_use &&
            Order::where('user_id', $user->id)
                ->where('coupon_id', $promotion->id)
                ->where('status', '!=', 'cancelled')
                ->count() >= $promotion->max_use
        ) {
            return;
        }

        foreach ($user->cartItems as $cartItem) {
            $cartItem->discounts()->sync([$promotion->id]);
        }

        $doctor = Doctor::where('token', $code)->first();

        if ($doctor) {
            $user->prescriber_id = $doctor->token;
            $user->save();
        }
    }

    public function removeCoupon(Request $request)
    {
        $user = auth()->user();

        foreach ($user->cartItems as $cartItem) {

            // Recupera i codici sconto prima di eliminarli
            $discounts = $cartItem->discounts()->get();

            foreach ($discounts as $discount) {

                // Rimuove il medico solo se il codice coincide
                if (
                    $user->prescriber_id !== null &&
                    strcasecmp($discount->name, $user->prescriber_id) === 0
                ) {
                    $user->prescriber_id = null;
                    $user->save();
                }
            }

            // Rimuove gli sconti dal carrello
            $cartItem->discounts()->detach();
        }

        return response()->json([
            'success' => true,
            'message' => 'Coupon rimosso.'
        ]);
    }
}
