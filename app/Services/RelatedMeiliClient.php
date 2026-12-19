<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RelatedMeiliClient
{
    public function index(): string
    {
        $index = (string) config('f19-related.index');
        // Protezione contro la modifica accidentale dell'indice dell'admin.
        if (!preg_match('/^farmacia19_related_[a-zA-Z0-9_-]+$/D', $index)) {
            throw new RuntimeException('Nome indice pubblico non valido.');
        }
        return $index;
    }

    public function path(string $suffix = ''): string
    {
        return '/indexes/'.$this->index().$suffix;
    }

    public function request(string $method, string $path, ?array $payload = null, bool $write = false): Response
    {
        $host = rtrim((string) config('f19-related.host'), '/');
        $key = (string) config($write ? 'f19-related.index_key' : 'f19-related.search_key');
        if ($host === '' || !preg_match('~^https?://~i', $host) || $key === '') {
            throw new RuntimeException('Configurazione Meilisearch incompleta.');
        }
        $http = Http::acceptJson()->asJson()->withToken($key)
            ->withOptions([
                'connect_timeout' => $write ? 3.0 : 0.20,
                'timeout' => $write ? 30.0 : 0.75,
                'allow_redirects' => false,
            ]);
        return $http->send($method, $host.$path, $payload === null ? [] : ['json' => $payload]);
    }

    public function json(string $method, string $path, ?array $payload = null, bool $write = false): array
    {
        $response = $this->request($method, $path, $payload, $write);
        // Non propagare request/header o segreti nei log in caso di errore.
        if (!$response->successful() || !is_array($response->json())) {
            throw new RuntimeException('Meilisearch HTTP '.$response->status());
        }
        return $response->json();
    }

    /** Le scritture sono asincrone: non segnare il sync riuscito finché il task non è terminato. */
    public function wait(array $task): void
    {
        $id = $task['taskUid'] ?? null;
        if (!is_int($id) && !ctype_digit((string) $id)) throw new RuntimeException('Task Meilisearch non valido.');
        $deadline = microtime(true) + 600;
        do {
            $result = $this->json('GET', '/tasks/'.(int) $id, null, true);
            $status = $result['status'] ?? '';
            if ($status === 'succeeded') return;
            if (in_array($status, ['failed', 'canceled'], true)) {
                throw new RuntimeException('Task Meilisearch #'.$id.' '.$status.' ('.($result['error']['code'] ?? 'errore').').');
            }
            usleep(500000);
        } while (microtime(true) < $deadline);
        throw new RuntimeException('Timeout task Meilisearch #'.$id.'.');
    }
}
