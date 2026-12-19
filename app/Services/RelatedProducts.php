<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

final class RelatedProducts
{
    public function __construct(private RelatedMeiliClient $client) {}

    public function forProduct(Product $product, int $limit = 4): Collection
    {
        $limit = max(1, min(12, $limit));
        try {
            $product->loadMissing(['tags', 'brandRelation', 'category']);
            if ($this->medicine($product)) return collect();

            $source = $this->profile($product);
            $generation = '0';
            try {
                $generation = (string) Cache::get('f19-related:generation', '0');
                $key = 'f19-related:v1:'.hash('sha256', $generation.'|'.$this->client->index().'|'.json_encode($source));
                $ids = Cache::get($key);
            } catch (\Throwable $e) {
                $key = null;
                $ids = null;
            }

            try {
                if (!is_array($ids)) {
                    $candidates = $this->meiliCandidates($source);
                    $ids = $this->rank($source, $this->eligible($product)->whereIntegerInRaw('products.id', $candidates)
                        ->with(['tags','brandRelation','category'])->get());
                    if ($key !== null) {
                        try { Cache::put($key, $ids, max(10, (int) config('f19-related.cache_seconds', 120))); }
                        catch (\Throwable $e) { /* Il DB resta la fonte autorevole. */ }
                    }
                }
            } catch (\Throwable $e) {
                // Timeout o indice non disponibile: nessuna attesa ulteriore.
                $ids = [];
            }

            $result = $this->fresh($product, $ids, $limit);
            if ($result->count() < $limit) {
                $fallback = $this->rank($source, $this->fallback($product, $source));
                $result = $this->fresh($product, array_values(array_unique(array_merge($ids, $fallback))), $limit);
            }
            return $result;
        } catch (\Throwable $e) {
            // Una raccomandazione non deve mai rendere indisponibile la scheda.
            return collect();
        }
    }

    private function medicine(Product $product): bool
    {
        $flag = $product->getAttributes()['sop_otc'] ?? null;
        $flag = Str::lower((string) $flag);
        if ((is_numeric($flag) && (int) $flag > 0) || in_array($flag, ['sop','otc','true','si','sì','s'], true)) return true;
        $category = Str::lower(Str::ascii((string) ($product->category?->name ?? '')));
        return preg_match('/\b(?:farmaci|medicinali)\b/', $category) === 1;
    }

    private function profile(Product $product): array
    {
        $brand = RelatedProductText::terms((string) ($product->brandRelation?->name ?? ''), 12);
        $name = RelatedProductText::terms((string) $product->name, 24);
        $desc = (string) $product->description;
        return [
            'id' => (int) $product->id,
            'category' => (int) $product->category_id,
            'subcategory' => (int) $product->subcategory_id,
            'brand_id' => (int) $product->brand_id,
            'group' => (int) $product->product_group_id,
            'name' => $name,
            'specific' => array_values(array_diff($name, $brand)),
            'description' => RelatedProductText::terms(RelatedProductText::clean($desc)),
            'description_query' => RelatedProductText::descriptionQuery($desc, array_merge($name, $brand)),
            'tags' => $product->tags->pluck('id')->map(fn ($id) => (int) $id)->filter()->unique()->values()->all(),
        ];
    }

    private function meiliCandidates(array $source): array
    {
        $common = [
            'indexUid' => $this->client->index(),
            'attributesToRetrieve' => ['id'],
            'matchingStrategy' => 'last',
            'filter' => ['id != '.$source['id']],
            'limit' => 60,
        ];
        $queries = [];
        $add = function (string $q, array $filters, array $attributes) use (&$queries, $common): void {
            $query = $common;
            $query['q'] = $q;
            $query['filter'] = array_merge($common['filter'], $filters);
            if ($q !== '') $query['attributesToSearchOn'] = $attributes;
            $queries[] = $query;
        };
        $category = $source['category'] > 0 ? ['category_id = '.$source['category']] : [];
        $name = implode(' ', array_slice($source['specific'] ?: $source['name'], 0, 7));
        if ($name !== '') $add($name, $category, ['name','group_name','tags']);
        // Una seconda ricerca senza categoria trova famiglie affini classificate diversamente.
        if ($name !== '' && $category) $add($name, [], ['name','group_name']);
        if ($source['description_query']) {
            $add(implode(' ', $source['description_query']), $category, ['description','name','tags']);
        }
        if ($source['tags']) {
            $add('', ['tag_ids IN ['.implode(',', array_slice($source['tags'], 0, 50)).']'], []);
        }
        if ($source['subcategory'] > 0) {
            $add('', ['subcategory_id = '.$source['subcategory']], []);
        }
        if (!$queries) return [];
        $response = $this->client->json('POST', '/multi-search', ['queries' => $queries]);
        $results = $response['results'] ?? null;
        if (!is_array($results) || count($results) !== count($queries)) {
            throw new RuntimeException('Risultati correlati non validi.');
        }
        $ids = [];
        foreach ($results as $result) {
            if (!is_array($result['hits'] ?? null)) throw new RuntimeException('Risultati correlati non validi.');
            foreach ($result['hits'] as $hit) {
                $id = $hit['id'] ?? null;
                if (is_scalar($id) && ctype_digit((string) $id) && (int) $id > 0) $ids[(int) $id] = (int) $id;
            }
        }
        return array_values($ids);
    }

    private function eligible(Product $product): Builder
    {
        // Global scope not_hidden del modello: prodotto e categoria visibili.
        $query = Product::query()->where('products.id', '<>', $product->id);
        if ($product->product_group_id) {
            $query->where(fn ($q) => $q->whereNull('products.product_group_id')
                ->orWhere('products.product_group_id', '<>', $product->product_group_id));
        }
        return $query;
    }

    private function fallback(Product $product, array $source): Collection
    {
        if (!$source['tags'] && !$source['subcategory'] && !$source['category']) return collect();
        return $this->eligible($product)->where('products.stock', '>', 0)
            ->where(function ($q) use ($source) {
                $q->whereRaw('1 = 0');
                if ($source['subcategory']) $q->orWhere('products.subcategory_id', $source['subcategory']);
                if ($source['tags']) $q->orWhereHas('tags', fn ($t) => $t->whereIn('tags.id', $source['tags']));
                // Categoria sola solo se non esistono segnali più precisi.
                if (!$source['subcategory'] && !$source['tags'] && $source['category']) {
                    $q->orWhere('products.category_id', $source['category']);
                }
            })->with(['tags','brandRelation','category'])->orderBy('products.id')->limit(120)->get();
    }

    private function rank(array $source, Collection $candidates): array
    {
        $rank = [];
        foreach ($candidates as $product) {
            if ($this->medicine($product)) continue;
            $candidate = $this->profile($product);
            $name = RelatedProductText::similarity($source['specific'], $candidate['specific']);
            $desc = RelatedProductText::similarity($source['description'], $candidate['description']);
            $cross = max(RelatedProductText::similarity($source['specific'], $candidate['description']),
                RelatedProductText::similarity($source['description'], $candidate['specific']));
            $tags = RelatedProductText::similarity($source['tags'], $candidate['tags']);
            $sub = $source['subcategory'] > 0 && $source['subcategory'] === $candidate['subcategory'];
            $category = $source['category'] > 0 && $source['category'] === $candidate['category'];
            $brand = $source['brand_id'] > 0 && $source['brand_id'] === $candidate['brand_id'];
            // Brand o categoria generica da soli non giustificano una correlazione.
            if ($name < 0.12 && $desc < 0.18 && $cross < 0.16 && !$tags && !$sub) continue;
            if (!$category && !$sub && !$tags && $name < 0.35 && $desc < 0.32) continue;
            $score = 48*$name + 28*$desc + 12*$cross + 22*$tags
                + ($sub ? 14 : 0) + ($category ? 5 : 0) + ($brand ? 4 : 0);
            $rank[$candidate['id']] = $score;
        }
        uksort($rank, fn ($a, $b) => ($rank[$b] <=> $rank[$a]) ?: ($a <=> $b));
        return array_keys($rank);
    }

    private function fresh(Product $product, array $ids, int $limit): Collection
    {
        if (!$ids) return collect();
        // Non mettere in cache prezzo, giacenza o oggetti Eloquent.
        $rows = $this->eligible($product)->whereIntegerInRaw('products.id', $ids)
            ->where('products.stock', '>', 0)->with('category')->get()->keyBy('id');
        $seen = [];
        $selected = collect();
        foreach ($ids as $id) {
            $item = $rows->get($id);
            if (!$item || $this->medicine($item)) continue;
            $key = $item->product_group_id ? 'g:'.$item->product_group_id : 'p:'.$item->id;
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $selected->push($item);
            if ($selected->count() >= $limit) break;
        }
        return $selected;
    }
}
