<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use RuntimeException;

class MeiliPublicProductSearch
{
    public function __construct(private PublicMeiliClient $client) {}

    private function terms(string $text): array
    {
        return preg_split('/[^a-z0-9]+/', $this->normalize($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    private function normalize(string $text): string
    {
        return trim(preg_replace('/\s+/', ' ', Str::lower(Str::ascii($text))) ?? '');
    }

    /** La ricerca per radice amplia soltanto i candidati, non è un risultato automatico. */
    public function rootQuery(string $search): ?string
    {
        $words = $this->terms($search);
        for ($i = count($words) - 1; $i >= 0; $i--) {
            $word = $words[$i];
            if (strlen($word) < 8 || !ctype_alpha($word)) continue;
            $prefix = substr($word, 0, min(12, max(5, (int) ceil(strlen($word) * 0.7))));
            if ($prefix === $word) continue;
            unset($words[$i]);
            $words[] = $prefix; // Meilisearch fa prefix matching sull'ultima parola.
            return implode(' ', $words);
        }
        return null;
    }

    public function relevance(array $hit, string $search, PublicProductSearch $sql, bool $fromRootOnly): ?int
    {
        $normalized = $this->normalize($search);
        $terms = $this->terms($search);
        foreach (['ean','minsan'] as $field) {
            if (!empty($hit[$field]) && $this->normalize((string) $hit[$field]) === $normalized) return 0;
        }
        $names = [$this->normalize((string) ($hit['name'] ?? '')), $this->normalize((string) ($hit['group_name'] ?? ''))];
        $best = null;
        foreach ($names as $name) {
            if ($name === '') continue;
            if ($name === $normalized) $rank = 10;
            elseif (str_starts_with($name, $normalized)) $rank = 20;
            elseif (str_contains($name, $normalized)) $rank = 30;
            elseif ($terms && collect($terms)->every(fn ($term) => str_contains($name, $term))) $rank = 40;
            else {
                $similar = $terms ? $sql->similarityScore($terms, $name) : null;
                if ($similar === null) continue;
                $rank = 100 + $similar;
            }
            $best = $best === null ? $rank : min($best, $rank);
        }
        // Un risultato trovato tramite radice ma senza reale affinità del nome
        // viene scartato. I risultati Meili principali tramite tag/brand restano in coda.
        return $best ?? ($fromRootOnly ? null : 10000);
    }

    public function paginate(Builder $base, string $search, int $perPage, PublicProductSearch $sql, array $filters = []): LengthAwarePaginator
    {
        // I codici numerici esatti sono recuperati direttamente da MySQL:
        // preserva EAN/MINSAN e la variante corretta anche prima del prossimo sync.
        if (ctype_digit($search)) {
            $exact = (clone $base)->where(fn ($q) => $q->where('products.ean', $search)->orWhere('products.minsan', $search))
                ->orderBy('products.id')->get(['products.id', 'products.product_group_id']);
            if ($exact->isNotEmpty()) return $this->page($base, $exact->pluck('id')->all(), $perPage);
        }

        $index = $this->client->index();
        $max = max(50, min(2000, (int) config('f19-search.max_candidates', 1000)));
        $rootLimit = max(20, min($max, (int) config('f19-search.root_candidates', 200)));
        $filter = [];
        foreach (['category_id', 'brand_id', 'tag_ids'] as $field) {
            if (isset($filters[$field]) && (int) $filters[$field] > 0) $filter[] = $field.' = '.(int) $filters[$field];
        }
        $common = [
            'indexUid' => $index, 'matchingStrategy' => 'all',
            'attributesToRetrieve' => ['id', 'name', 'group_name', 'ean', 'minsan'],
        ];
        if ($filter) $common['filter'] = $filter;
        $queries = [array_merge($common, ['q' => $search, 'limit' => $max])];
        $root = $this->rootQuery($search);
        if ($root !== null) {
            $queries[] = array_merge($common, ['q' => $root, 'limit' => $rootLimit, 'attributesToSearchOn' => ['name','group_name']]);
        }
        $response = $this->client->json('POST', '/multi-search', ['queries' => $queries]);
        $results = $response['results'] ?? null;
        if (!is_array($results) || count($results) !== count($queries)) throw new RuntimeException('Risposta ricerca non valida.');

        $candidates = [];
        $position = 0;
        foreach ($results as $source => $result) {
            if (!isset($result['hits']) || !is_array($result['hits'])) throw new RuntimeException('Risultati Meilisearch non validi.');
            foreach ($result['hits'] as $hit) {
                if (!is_array($hit) || !isset($hit['id']) || !ctype_digit((string) $hit['id']) || (int) $hit['id'] <= 0) continue;
                $id = (int) $hit['id'];
                if (isset($candidates[$id])) continue;
                $rank = $this->relevance($hit, $search, $sql, $source !== 0);
                if ($rank !== null) $candidates[$id] = ['id' => $id, 'rank' => $rank, 'position' => $position++];
            }
        }
        uasort($candidates, fn ($a, $b) => [$a['rank'], $a['position'], $a['id']] <=> [$b['rank'], $b['position'], $b['id']]);
        return $this->page($base, array_keys($candidates), $perPage);
    }

    private function page(Builder $base, array $ids, int $perPage): LengthAwarePaginator
    {
        // Il DB applica IN OGNI CASO visibility, categoria, tag, brand,
        // offerte, disponibilità e altri vincoli del controller.
        $visible = $ids ? (clone $base)->whereIntegerInRaw('products.id', $ids)
            ->get(['products.id','products.product_group_id'])->keyBy('id') : collect();
        $representatives = [];
        $seen = [];
        foreach ($ids as $id) {
            $product = $visible->get($id);
            if (!$product) continue;
            $key = $product->product_group_id === null ? 'p:'.$id : 'g:'.$product->product_group_id;
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $representatives[] = $id;
        }
        $page = LengthAwarePaginator::resolveCurrentPage('page');
        $slice = array_slice($representatives, max(0, ($page - 1) * $perPage), $perPage);
        // Prezzi, immagini, giacenze e varianti sono riletti solo per la pagina.
        $fresh = $slice ? (clone $base)->whereIntegerInRaw('products.id', $slice)
            ->with('productGroup.products')->get()->keyBy('id') : collect();
        $items = collect($slice)->map(fn ($id) => $fresh->get($id))->filter()->values();
        return (new LengthAwarePaginator($items, count($representatives), $perPage, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(), 'pageName' => 'page',
        ]))->withQueryString();
    }
}
