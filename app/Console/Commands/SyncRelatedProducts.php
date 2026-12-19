<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\RelatedMeiliClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SyncRelatedProducts extends Command
{
    protected $signature = 'farmacia19:related-sync {--force : Riscrivi tutti i documenti} {--changes : Processa solo le modifiche in coda} {--check : Verifica accesso in lettura al nuovo indice}';
    protected $description = 'Sincronizza l’indice dedicato ai prodotti correlati Farmacia19';
    private const VERSION = 1;

    public function handle(RelatedMeiliClient $client): int
    {
        if ($this->option('check')) {
            try {
                $result = $client->json('POST', $client->path('/search'), ['q'=>'', 'limit'=>1, 'attributesToRetrieve'=>['id']]);
                if (!is_array($result['hits'] ?? null) || !$result['hits']) throw new RuntimeException('Indice vuoto o non disponibile.');
                $this->info('OK: indice correlati accessibile tramite chiave di ricerca.');
                return self::SUCCESS;
            } catch (\Throwable $e) {
                $this->error('Controllo non riuscito: verificare indice e chiave F19_RELATED_SEARCH_KEY.');
                return self::FAILURE;
            }
        }
        if ($this->option('changes') && $this->option('force')) {
            $this->error('Usare --changes oppure --force, non entrambi.');
            return self::FAILURE;
        }
        try {
            // Evita qualsiasi chiamata Meilisearch e lettura del catalogo a coda vuota.
            if ($this->option('changes') && !DB::table('f19_related_changes')->exists()) return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Coda live non disponibile: verificare la migrazione.');
            return self::FAILURE;
        }
        $dir = storage_path('app/f19-related');
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            $this->error('Impossibile creare la cartella di sincronizzazione.');
            return self::FAILURE;
        }
        try {
            $name = hash('sha256', config('f19-related.host').'|'.$client->index());
            $lock = fopen($dir.'/'.$name.'.lock', 'c');
            if (!$lock) throw new RuntimeException('Impossibile aprire il lock.');
            try {
                if (!flock($lock, LOCK_EX | LOCK_NB)) {
                    if (!$this->option('changes')) $this->info('Sincronizzazione già in corso.');
                    return self::SUCCESS;
                }
                $file = $dir.'/'.$name.'.json';
                if ($this->option('changes')) $this->syncChanges($client, $file);
                else $this->sync($client, $file);
                return self::SUCCESS;
            } finally {
                fclose($lock);
            }
        } catch (\Throwable $e) {
            // Evita la stampa di URL/header contenenti credenziali.
            $this->error('Sincronizzazione fallita: '.($e instanceof RuntimeException && get_class($e) === RuntimeException::class ? $e->getMessage() : get_class($e)));
            return self::FAILURE;
        }
    }

    private function sync(RelatedMeiliClient $client, string $file): void
    {
        $response = $client->request('GET', $client->path(), null, true);
        $created = $response->status() === 404;
        if ($created) {
            $client->wait($client->json('POST', '/indexes', ['uid' => $client->index(), 'primaryKey' => 'id'], true));
        } elseif (!$response->successful()) {
            throw new RuntimeException('Verifica indice: HTTP '.$response->status());
        }
        $index = $client->json('GET', $client->path(), null, true);
        if (($index['primaryKey'] ?? null) !== 'id' || empty($index['createdAt'])) throw new RuntimeException('Indice non compatibile.');
        $state = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $pending = $file.'.pending';
        $valid = !$created && !is_file($pending) && is_array($state) && ($state['created_at'] ?? null) === $index['createdAt'] && is_array($state['hashes'] ?? null);
        $previous = $valid ? $state['hashes'] : [];

        if (!$valid && !$created) {
            // Recupera gli ID già presenti per eliminare anche quelli obsoleti
            // quando il file di stato viene perso.
            $offset = 0;
            do {
                $batch = $client->json('GET', $client->path('/documents?fields=id&limit=1000&offset='.$offset), null, true);
                if (!is_array($batch['results'] ?? null) || !isset($batch['total'])) throw new RuntimeException('Elenco documenti non valido.');
                foreach ($batch['results'] as $doc) {
                    if (isset($doc['id'])) $previous[(int) $doc['id']] = null;
                }
                $offset += count($batch['results']);
                if (!$batch['results']) break;
            } while ($offset < (int) $batch['total']);
        }

        if (file_put_contents($pending, 'in progress', LOCK_EX) === false) throw new RuntimeException('Impossibile scrivere il marker di sincronizzazione.');

        if (!$valid || ($state['version'] ?? null) !== self::VERSION || $this->option('force')) {
            $client->wait($client->json('PATCH', $client->path('/settings'), [
                'searchableAttributes' => ['name', 'group_name', 'tags', 'description', 'brand'],
                'displayedAttributes' => ['id'],
                'filterableAttributes' => ['id', 'category_id', 'subcategory_id', 'brand_id', 'tag_ids'],
                'typoTolerance' => ['enabled' => true, 'disableOnNumbers' => true, 'disableOnAttributes' => []],
                'pagination' => ['maxTotalHits' => 1000],
            ], true));
        }

        $current = [];
        $updated = 0;
        $force = (bool) $this->option('force');
        $this->productQuery()->chunkById(100, function ($products) use ($client, &$current, &$updated, $previous, $force) {
                $docs = [];
                foreach ($products as $product) {
                    $id = (int) $product->id;
                    $doc = $this->document($product);
                    $hash = $this->digest($doc);
                    $current[$id] = $hash;
                    if ($force || ($previous[$id] ?? null) !== $hash) $docs[] = $doc;
                }
                if ($docs) {
                    $client->wait($client->json('POST', $client->path('/documents?primaryKey=id'), $docs, true));
                    $updated += count($docs);
                }
            }, 'id');

        $remove = array_keys(array_diff_key($previous, $current));
        foreach (array_chunk($remove, 500) as $ids) {
            $client->wait($client->json('POST', $client->path('/documents/delete-batch'), array_map('intval', $ids), true));
        }

        $this->writeState($file, $index['createdAt'], $current);
        if (!unlink($pending)) throw new RuntimeException('Impossibile rimuovere il marker di sincronizzazione.');
        if ($updated || $remove || !$valid) $this->invalidateRelatedCache();
        $this->info('OK: '.count($current).' prodotti, '.$updated.' aggiornati, '.count($remove).' rimossi.');
    }

    /**
     * Aggiornamento incrementale. Il lock è condiviso col sync completo.
     * La revisione impedisce di perdere una modifica arrivata durante il task.
     */
    private function syncChanges(RelatedMeiliClient $client, string $file): void
    {
        $deadline = microtime(true) + 20;
        $pending = $file.'.pending';
        $state = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        if (is_file($pending) || !is_array($state) || !is_array($state['hashes'] ?? null)
            || empty($state['created_at']) || ($state['version'] ?? null) !== self::VERSION) {
            $this->sync($client, $file);
            $state = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        }

        // Se l'indice viene ricreato, non fidarsi dei fingerprint precedenti.
        $index = $client->request('GET', $client->path(), null, true);
        if ($index->status() === 404 || ($index->successful() && $index->json('createdAt') !== $state['created_at'])) {
            $this->sync($client, $file);
            $state = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        } elseif (!$index->successful()) {
            throw new RuntimeException('Verifica indice: HTTP '.$index->status());
        }

        $hashes = $state['hashes'];
        $processed = 0;
        do {
            $queue = DB::table('f19_related_changes')->orderBy('product_id')->limit(100)->get();
            if ($queue->isEmpty()) break;
            $ids = $queue->pluck('product_id')->map(fn ($id) => (int) $id)->all();
            $docs = [];
            $remove = array_fill_keys($ids, true);
            foreach ($this->productQuery()->whereIntegerInRaw('products.id', $ids)->get() as $product) {
                $id = (int) $product->id;
                $doc = $this->document($product);
                $hashes[$id] = $this->digest($doc);
                // Non saltare la scrittura in base allo stato: la coda può
                // essere stata aggiornata durante una sincronizzazione fallita.
                $docs[] = $doc;
                unset($remove[$id]);
            }

            // La coda è persistente: in caso di crash/errore, il batch
            // rimane e viene rispedito in modo idempotente al prossimo tentativo.
            if ($docs) {
                $client->wait($client->json('POST', $client->path('/documents?primaryKey=id'), $docs, true));
            }
            $removeIds = array_keys($remove);
            if ($removeIds) {
                $client->wait($client->json('POST', $client->path('/documents/delete-batch'), array_map('intval', $removeIds), true));
                foreach ($removeIds as $id) unset($hashes[$id]);
            }
            $this->writeState($file, $state['created_at'], $hashes);

            // Al termine dei task Meili e della scrittura dello stato,
            // cancella SOLO la specifica revisione letta all'inizio.
            $pairs = [];
            $bindings = [];
            foreach ($queue as $row) {
                $pairs[] = '(?,?)';
                $bindings[] = $row->product_id;
                $bindings[] = $row->revision;
            }
            DB::table('f19_related_changes')
                ->whereRaw('(product_id, revision) IN ('.implode(',', $pairs).')', $bindings)->delete();
            $this->invalidateRelatedCache();
            $processed += count($ids);
        } while (microtime(true) < $deadline);

        if ($processed) $this->info('OK live: '.$processed.' prodotti sincronizzati.');
    }

    private function invalidateRelatedCache(): void
    {
        try { \Illuminate\Support\Facades\Cache::forever('f19-related:generation', bin2hex(random_bytes(12))); }
        catch (\Throwable $e) { /* La cache ha comunque una scadenza breve. */ }
    }

    private function productQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return Product::query()
            ->select(['id','name','description','product_group_id','category_id','subcategory_id','brand_id'])
            ->with(['productGroup:id,name','brandRelation:id,name','tags:tags.id,tags.name,tags.slug']);
    }

    private function document(Product $product): array
    {
        $tags = $product->tags;
        return [
            'id' => (int) $product->id,
            'name' => (string) $product->name,
            'group_name' => (string) ($product->productGroup?->name ?? ''),
            'description' => \App\Services\RelatedProductText::clean((string) $product->description),
            'subcategory_id' => $product->subcategory_id === null ? null : (int) $product->subcategory_id,
            'brand' => (string) ($product->brandRelation?->name ?? ''),
            'tags' => $tags->flatMap(fn ($tag) => [$tag->name, $tag->slug])->filter()->unique()->sort()->values()->all(),
            'category_id' => $product->category_id === null ? null : (int) $product->category_id,
            'brand_id' => $product->brand_id === null ? null : (int) $product->brand_id,
            'tag_ids' => $tags->pluck('id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all(),
        ];
    }

    private function digest(array $doc): string
    {
        return hash('sha256', json_encode($doc, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    private function writeState(string $file, string $createdAt, array $hashes): void
    {
        $tmp = tempnam(dirname($file), 'sync-');
        if ($tmp === false) throw new RuntimeException('Impossibile scrivere lo stato.');
        try {
            $json = json_encode(['created_at' => $createdAt, 'version' => self::VERSION, 'hashes' => (object) $hashes], JSON_THROW_ON_ERROR);
            if (file_put_contents($tmp, $json) === false || !rename($tmp, $file)) throw new RuntimeException('Salvataggio stato non riuscito.');
        } finally {
            if (is_file($tmp)) unlink($tmp);
        }
    }
}
