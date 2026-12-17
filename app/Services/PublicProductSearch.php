<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PublicProductSearch
{
    // La ricerca esatta non ha alcun limite artificiale. Solo i candidati
    // approssimativi sono limitati per non eseguire Levenshtein su tutto il catalogo.
    private const FUZZY_LIMIT = 700;

    public function paginate(Builder $base, string $search, int $perPage = 12, array $filters = [])
    {
        if (config('f19-search.enabled', false)) {
            $breaker = 'f19-meili-fallback-'.sha1((string) config('f19-search.index'));
            try {
                if (!Cache::store('file')->has($breaker)) {
                    return app(MeiliPublicProductSearch::class)->paginate($base, $search, $perPage, $this, $filters);
                }
            } catch (\Throwable $e) {
                // Il sito resta utilizzabile; niente chiavi, payload o URL nei log.
                try {
                    if (Cache::store('file')->add($breaker, true, 30)) {
                        Log::warning('Farmacia19: Meilisearch non disponibile, fallback SQL', ['type' => get_class($e)]);
                    }
                } catch (\Throwable $ignore) {}
            }
        }

        $terms = $this->terms($search);
        $fuzzy = $this->fuzzyMatches($base, $search, $terms);

        // Considera l'intera ricerca esatta e le corrispondenze simili verificate.
        $ranked = (clone $base)->where(function ($q) use ($search, $terms, $fuzzy) {
            $this->exact($q, $search, $terms);
            if ($fuzzy) $q->orWhereIn('products.id', array_keys($fuzzy));
        })->select('products.id', 'products.product_group_id');

        [$sql, $bindings] = $this->rank($search, $terms, $fuzzy);
        $ranked->selectRaw($sql.' AS f19_rank', $bindings);

        // Seleziona la variante PIÙ pertinente di ciascun gruppo, senza
        // duplicati. Chiave ordinabile fissa: rank di 5 cifre + ID di 20 cifre.
        // Compatibile MySQL/MariaDB senza funzioni finestra né modifica schema.
        $best = DB::query()->fromSub($ranked->toBase(), 'f19_hits')
            ->selectRaw("MIN(CONCAT(LPAD(f19_rank, 5, '0'), LPAD(id, 20, '0'))) AS best")
            ->groupByRaw('product_group_id, CASE WHEN product_group_id IS NULL THEN id ELSE NULL END');

        return Product::query()
            ->joinSub($best, 'f19_best', function ($join) {
                $join->on('products.id', '=', DB::raw('CAST(SUBSTRING(f19_best.best, 6) AS UNSIGNED)'));
            })
            ->select('products.*')
            ->with('productGroup.products')
            ->orderBy('f19_best.best')
            ->paginate($perPage)->withQueryString();
    }

    private function terms(string $text): array
    {
        return array_values(array_unique(array_filter(
            preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [],
            fn ($word) => $word !== ''
        )));
    }

    private function pattern(string $text, bool $prefix = false): string
    {
        $literal = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text);
        return ($prefix ? '' : '%').$literal.'%';
    }

    private function contains($query, string $column, string $value, string $boolean = 'and'): void
    {
        $query->whereRaw("LOWER({$column}) LIKE LOWER(?) ESCAPE '!'", [$this->pattern($value)], $boolean);
    }

    private function exact(Builder $query, string $search, array $terms, bool $includeMetadata = true): void
    {
        $query->where(function ($q) use ($search, $terms, $includeMetadata) {
            $q->whereRaw('CAST(products.ean AS CHAR) = ?', [$search])->orWhereRaw('CAST(products.minsan AS CHAR) = ?', [$search]);
            $q->orWhere(function ($sub) use ($search, $terms) {
                foreach ($terms ?: [$search] as $term) $this->contains($sub, 'products.name', $term);
            });
            $q->orWhereHas('productGroup', function ($sub) use ($search, $terms) {
                foreach ($terms ?: [$search] as $term) $this->contains($sub, 'name', $term);
            });
            if ($includeMetadata) {
                $q->orWhereHas('tags', function ($sub) use ($search) {
                    $sub->where(function ($tag) use ($search) {
                        $this->contains($tag, 'tags.name', $search);
                        $this->contains($tag, 'tags.slug', $search, 'or');
                    });
                });
                $q->orWhereHas('brandRelation', fn ($sub) => $this->contains($sub, 'name', $search));
            }
        });
    }

    private function nameCondition(string $operator): string
    {
        // I nomi delle colonne e gli operatori sono costanti interne.
        $cond = $operator === '=' ? ' = LOWER(?)' : " LIKE LOWER(?) ESCAPE '!'";
        return '(LOWER(products.name)'.$cond.' OR EXISTS (SELECT 1 FROM product_groups AS f19_group'
            .' WHERE f19_group.id = products.product_group_id AND LOWER(f19_group.name)'.$cond.'))';
    }

    private function rank(string $search, array $terms, array $fuzzy): array
    {
        $sql = 'CASE WHEN (CAST(products.ean AS CHAR) = ? OR CAST(products.minsan AS CHAR) = ?) THEN 0';
        $bindings = [$search, $search];
        foreach ([['=', $search, 10], ['LIKE', $this->pattern($search, true), 20], ['LIKE', $this->pattern($search), 30]] as [$operator, $value, $rank]) {
            $sql .= ' WHEN '.$this->nameCondition($operator).' THEN '.$rank;
            array_push($bindings, $value, $value);
        }
        // Tutte le parole possono trovarsi in ordine diverso nel nome.
        if ($terms) {
            $parts = array_fill(0, count($terms), "LOWER(products.name) LIKE LOWER(?) ESCAPE '!'");
            $groupParts = array_fill(0, count($terms), "LOWER(f19_group.name) LIKE LOWER(?) ESCAPE '!'");
            $sql .= ' WHEN ('.implode(' AND ', $parts).') OR EXISTS (SELECT 1 FROM product_groups AS f19_group'
                .' WHERE f19_group.id = products.product_group_id AND '.implode(' AND ', $groupParts).') THEN 40';
            $patterns = array_map(fn ($term) => $this->pattern($term), $terms);
            $bindings = array_merge($bindings, $patterns, $patterns);
        }
        // Il nome simile segue i nomi esatti, ma precede le corrispondenze soltanto per tag/brand.
        if ($fuzzy) {
            $sql .= ' WHEN products.id IN ('.implode(',', array_fill(0, count($fuzzy), '?')).') THEN CASE products.id';
            $bindings = array_merge($bindings, array_keys($fuzzy));
            foreach ($fuzzy as $id => $rank) {
                $sql .= ' WHEN ? THEN ?';
                array_push($bindings, $id, $rank);
            }
            $sql .= ' ELSE 999 END';
        }
        return [$sql.' ELSE 10000 END', $bindings];
    }

    private function fuzzyMatches(Builder $base, string $search, array $terms): array
    {
        // Mai tolleranza sui codici numerici; evita anche ricerche molto lunghe.
        if (!$terms || count($terms) > 8 || !preg_match('/\p{L}/u', $search)) return [];
        $anchors = [];
        $strong = [];
        foreach ($terms as $term) {
            $normalized = Str::lower(Str::ascii($term));
            $length = strlen($normalized);
            if ($length < 5 || !preg_match('/[a-z]/', $normalized)) {
                $anchors[] = [$term];
                continue;
            }
            $prefix = substr($normalized, 0, min(8, max(4, (int) ceil($length * 0.6))));
            $longPrefix = substr($normalized, 0, min(12, max(strlen($prefix), (int) ceil($length * 0.85))));
            $strong[] = $longPrefix;
            if ($longPrefix !== $prefix) $strong[] = $prefix;
            $size = max(2, min(5, (int) floor($length / 3)));
            $anchors[] = array_values(array_unique([
                $term, $prefix, substr($normalized, 0, $size),
                substr($normalized, max(0, (int) floor(($length - $size) / 2)), $size),
                substr($normalized, -$size),
            ]));
        }
        if (!$strong) return [];

        // Un tag esatto non deve impedire di valutare la somiglianza del nome.
        // Escludiamo solamente codici e nomi già coperti dai punteggi 0–40.
        $exactIds = (clone $base)->where(fn ($q) => $this->exact($q, $search, $terms, false))
            ->select('products.id')->toBase();
        $candidates = (clone $base)->where(function ($q) use ($anchors) {
            $q->where(fn ($sub) => $this->anchorConditions($sub, 'products.name', $anchors))
                ->orWhereHas('productGroup', fn ($sub) => $this->anchorConditions($sub, 'name', $anchors));
        })->whereNotIn('products.id', $exactIds);

        // I candidati con radice comune sono valutati per primi.
        foreach ($strong as $prefix) {
            $p = $this->pattern($prefix);
            $candidates->orderByRaw('CASE WHEN '.$this->nameCondition('LIKE').' THEN 0 ELSE 1 END', [$p, $p]);
        }
        $candidates = $candidates->select('products.id', 'products.name', 'products.product_group_id')
            ->with('productGroup:id,name')->orderBy('products.id')->limit(self::FUZZY_LIMIT)->get();

        $result = [];
        foreach ($candidates as $product) {
            $scores = array_filter([
                $this->similarityScore($terms, $product->name),
                $this->similarityScore($terms, $product->productGroup?->name ?? ''),
            ], fn ($score) => $score !== null);
            if ($scores) $result[$product->id] = 100 + min($scores);
        }
        return $result;
    }

    private function anchorConditions(Builder $query, string $column, array $anchors): void
    {
        foreach ($anchors as $alternatives) {
            $query->where(function ($sub) use ($column, $alternatives) {
                foreach ($alternatives as $index => $anchor) {
                    $this->contains($sub, $column, $anchor, $index ? 'or' : 'and');
                }
            });
        }
    }

    /** Null = non pertinente. Un punteggio inferiore è più vicino alla ricerca. */
    public function similarityScore(array $terms, string $name): ?int
    {
        $words = $this->terms(Str::lower(Str::ascii($name)));
        if (!$words) return null;
        $total = 0;
        foreach ($terms as $raw) {
            $term = Str::lower(Str::ascii($raw));
            $length = strlen($term);
            if ($length === 0) return null;
            $best = null;
            foreach ($words as $word) {
                // Il numero deve essere identico (o seguito da un'unità),
                // non una sottostringa di un dosaggio diverso.
                if (ctype_digit($term)) {
                    $score = preg_match('/^'.preg_quote($term, '/').'(?:[a-z]+)?$/D', $word) ? 0 : null;
                } elseif (str_contains($word, $term)) {
                    $score = 0;
                } else {
                    $score = $this->wordDistance($term, $word);
                }
                if ($score !== null) $best = $best === null ? $score : min($best, $score);
            }
            if ($best === null) return null;
            $total += $best;
        }
        return $total;
    }

    private function wordDistance(string $term, string $word): ?int
    {
        $length = strlen($term);
        if ($length < 5 || $length > 160 || strlen($word) < 4 || strlen($word) > 160 || !preg_match('/^[a-z]+$/', $term) || !preg_match('/^[a-z]+$/', $word)) return null;

        $distance = levenshtein($term, $word);
        $allowed = $length < 8 ? 1 : ($length < 12 ? 2 : 3);

        // Una radice IDENTICA all'inizio è più significativa di una distanza
        // di edit bassa su una parola generica. Es.:
        // MYCOLLAGENE -> MYCOLLAGENLAB prima di COLLAGENE.
        $common = 0;
        $minLength = min($length, strlen($word));
        while ($common < $minLength && $term[$common] === $word[$common]) $common++;
        if ($common >= max(5, (int) ceil($length * 0.6)) && $common >= (int) ceil(strlen($word) * 0.5)) {
            // Fascia 1–17: privilegia la maggiore porzione iniziale in comune.
            return 1 + min(8, $length - $common) + min(8, strlen($word) - $common);
        }
        // Fascia 25+: errori di digitazione anche nelle lettere iniziali.
        // Rimane valida, ma sempre dopo la corrispondenza della radice lunga.
        if ($distance <= $allowed) return 25 + $distance;
        if (strlen($word) > $length && $length >= 6) {
            $distance = levenshtein($term, substr($word, 0, $length));
            if ($distance <= $allowed) return 35 + $distance;
        }
        return null;
    }
}
