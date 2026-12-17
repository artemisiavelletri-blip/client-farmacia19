<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\PublicProductSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductSearchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $raw = $request->query('q', '');
        $term = is_string($raw) ? trim(mb_substr($raw, 0, 160)) : '';
        $term = preg_replace('/\s+/u', ' ', $term) ?? '';
        if ($term === '') {
            return $this->respond(collect(), 1, 1, 0);
        }

        // Codici EAN/MINSAN: conserva l'esatta variante identificata dallo scanner.
        // Non raggruppare questa ricerca: Flutter deve conoscere l'ID della variante.
        $exact = Product::query()
            ->where(fn ($query) => $query->where('ean', $term)->orWhere('minsan', $term))
            ->orderBy('id')
            ->first();
        if ($exact !== null) {
            return $this->respond(collect([$exact]), 1, 1, 1);
        }

        // Stesso indice Meilisearch, pertinenza e fallback SQL del sito pubblico.
        // Il servizio seleziona il risultato migliore per ogni gruppo di varianti.
        $page = app(PublicProductSearch::class)->paginate(Product::query(), $term, 20);

        return $this->respond($page->getCollection(),
            $page->currentPage(), $page->lastPage(), $page->total());
    }

    private function respond($products, int $current, int $last, int $total): JsonResponse
    {
        $groupIds = $products->pluck('product_group_id')->filter()->unique()->values();
        $groups = DB::table('product_groups')->whereIn('id', $groupIds)->get()->keyBy('id');

        return response()->json([
            'data' => $products->map(function ($product) use ($groups) {
                $group = $product->product_group_id
                    ? $groups->get($product->product_group_id) : null;
                $item = CategoryProductsController::productJson($product);
                $item['group_name'] = $group?->name;
                $item['group_image_url'] = CategoryProductsController::groupImageUrl($group?->image);
                // Per la griglia dei risultati testuali il gruppo ha una sua immagine.
                // L'immagine della variante resta in variant_image_url per lo scanner.
                $item['variant_image_url'] = $item['image_url'];
                if ($group !== null) {
                    $item['image_url'] = $item['group_image_url'] ?? '';
                }
                return $item;
            })->values(),
            'pagination' => [
                'current_page' => $current,
                'last_page' => $last,
                'per_page' => 20,
                'total' => $total,
            ],
        ]);
    }
}