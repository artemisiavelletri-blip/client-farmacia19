<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\PublicMeiliClient;
use Illuminate\Console\Command;
use RuntimeException;

class SyncPublicProductSearch extends Command
{
    protected $signature = 'farmacia19:search-sync {--force : Riscrivi tutti i documenti}';
    protected $description = 'Sincronizza l’indice pubblico Farmacia19 con il catalogo MySQL';
    private const VERSION = 1;

    public function handle(PublicMeiliClient $client): int
    {
        $dir = storage_path('app/f19-search');
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            $this->error('Impossibile creare la cartella di sincronizzazione.');
            return self::FAILURE;
        }
        try {
            $name = hash('sha256', config('f19-search.host').'|'.$client->index());
            $lock = fopen($dir.'/'.$name.'.lock', 'c');
            if (!$lock) throw new RuntimeException('Impossibile aprire il lock.');
            try {
                if (!flock($lock, LOCK_EX | LOCK_NB)) {
                    $this->info('Sincronizzazione già in corso.');
                    return self::SUCCESS;
                }
                $this->sync($client, $dir.'/'.$name.'.json');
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

    private function sync(PublicMeiliClient $client, string $file): void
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
                'searchableAttributes' => ['name', 'group_name', 'ean', 'minsan', 'brand', 'tags'],
                'displayedAttributes' => ['id', 'name', 'group_name', 'ean', 'minsan'],
                'filterableAttributes' => ['category_id', 'brand_id', 'tag_ids'],
                'typoTolerance' => ['enabled' => true, 'disableOnNumbers' => true, 'disableOnAttributes' => ['ean', 'minsan']],
                'pagination' => ['maxTotalHits' => 2000],
            ], true));
        }

        $current = [];
        $updated = 0;
        $force = (bool) $this->option('force');
        Product::query()
            ->select(['id','name','ean','minsan','product_group_id','category_id','brand_id'])
            ->with(['productGroup:id,name','brandRelation:id,name','tags:tags.id,tags.name,tags.slug'])
            ->chunkById(500, function ($products) use ($client, &$current, &$updated, $previous, $force) {
                $docs = [];
                foreach ($products as $product) {
                    $id = (int) $product->id;
                    $tags = $product->tags;
                    $tagIds = $tags->pluck('id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
                    $tagNames = $tags->flatMap(fn ($tag) => [$tag->name, $tag->slug])->filter()->unique()->sort()->values()->all();
                    $doc = [
                        'id' => $id,
                        'name' => (string) $product->name,
                        'group_name' => (string) ($product->productGroup?->name ?? ''),
                        'ean' => (string) $product->ean,
                        'minsan' => (string) $product->minsan,
                        'brand' => (string) ($product->brandRelation?->name ?? ''),
                        'tags' => $tagNames,
                        'category_id' => $product->category_id === null ? null : (int) $product->category_id,
                        'brand_id' => $product->brand_id === null ? null : (int) $product->brand_id,
                        'tag_ids' => $tagIds,
                    ];
                    $hash = hash('sha256', json_encode($doc, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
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

        $tmp = tempnam(dirname($file), 'sync-');
        if ($tmp === false) throw new RuntimeException('Impossibile scrivere lo stato.');
        try {
            $json = json_encode(['created_at' => $index['createdAt'], 'version' => self::VERSION, 'hashes' => (object) $current], JSON_THROW_ON_ERROR);
            if (file_put_contents($tmp, $json) === false || !rename($tmp, $file)) throw new RuntimeException('Salvataggio stato non riuscito.');
        } finally {
            if (is_file($tmp)) unlink($tmp);
        }
        if (!unlink($pending)) throw new RuntimeException('Impossibile rimuovere il marker di sincronizzazione.');
        $this->info('OK: '.count($current).' prodotti, '.$updated.' aggiornati, '.count($remove).' rimossi.');
    }
}
