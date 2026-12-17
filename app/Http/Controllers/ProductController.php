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
        $search = null;

        $query = Product::where('category_id', $category->id);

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

        if (mb_strtolower($category->name) === 'calzature') {
            $query = $this->groupFootwearProducts($query);
        }

        $products = $query->with('productGroup.products')
            ->paginate(12)->onEachSide(0)->appends($request->except('_partial'));

        if ($request->ajax() && $request->boolean('_partial')) {
            return response()->view('products.partials', compact('products'))
                ->header('X-Farmacia19-Partial', 'products');
        }

        $subcategory = $category->subCategories()->orderBy('name')->get();
        // Due query aggregate al posto di una query per sottocategoria/brand.
        $categoryProducts = Product::where('category_id', $category->id);
        $subcategoryCounts = (clone $categoryProducts)->selectRaw('subcategory_id, COUNT(*) AS aggregate')
            ->groupBy('subcategory_id')->get()->pluck('aggregate', 'subcategory_id');
        $brandCounts = (clone $categoryProducts)->whereNotNull('brand_id')
            ->selectRaw('brand_id, COUNT(*) AS aggregate')->groupBy('brand_id')
            ->get()->pluck('aggregate', 'brand_id');
        $categoryBrands = Brand::whereIn('id', $brandCounts->keys())->orderBy('name')->get();
        $categoryProductCount = $subcategoryCounts->sum();

        return view('products.shop-grid', compact(
            'category', 'subcategory', 'products', 'search',
            'subcategoryCounts', 'brandCounts', 'categoryBrands', 'categoryProductCount'
        ));
    }

    public function shop_single(Request $request, $id)
    {
        $userId = auth()->id();
        $sessionId = session()->getId();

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

        $alreadyViewed = DB::table('product_views')
            ->where('product_id', $product->id)
            ->where(function ($query) use ($userId, $sessionId) {
                if ($userId) {
                    $query->where('user_id', $userId);
                } else {
                    $query->where('session_id', $sessionId);
                }
            })
            ->whereDate('viewed_at', today())
            ->exists();

        if (!$alreadyViewed) {
            DB::table('product_views')->insert([
                'product_id' => $product->id,
                'user_id' => $userId,
                'session_id' => $sessionId,
                'viewed_at' => now(),
            ]);

            $product->increment('views_count');
        }

        return view('products.shop-single', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'tags' => $tags,
            'variants' => $variants,
        ]);
    }

    public function shop_search($type = null)
    {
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

        $promotion = Promotion::whereRaw('LOWER(name) = ?', [strtolower($code)])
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

        if ($promotion->doctor_id && !$user->cartItems()->with('product')->get()->contains(fn ($item) => $promotion->appliesToProduct($item->product))) {
            return response()->json(['success' => false, 'message' => 'Nessun prodotto associato al medico nel carrello.'], 422);
        }
        $previous = $user->cartItems()->with('discounts')->get()->pluck('discounts')->flatten()->first();
        if ($previous && $user->prescriber_id && strcasecmp($previous->name, $user->prescriber_id) === 0) {
            $user->prescriber_id = null;
            $user->save();
            if ($request->hasSession()) $request->session()->forget('prescriber_id');
        }

        foreach ($user->cartItems as $cartItem) {
            $cartItem->discounts()->sync([$promotion->id]);
        }

        $doctor = $promotion->doctor_id ? $promotion->doctor : Doctor::whereRaw('LOWER(token) = ?', [strtolower($code)])->first();

        if ($doctor) {
            $user->prescriber_id = $doctor->token;
            $user->save();
            if ($request->hasSession()) $request->session()->put('prescriber_id', $doctor->token);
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
                    if ($request->hasSession()) $request->session()->forget('prescriber_id');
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
