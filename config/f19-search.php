<?php

return [
    // Attivare SOLO dopo la prima sincronizzazione riuscita.
    'enabled' => env('F19_MEILI_ENABLED', false),
    'live_enabled' => env('F19_MEILI_LIVE_ENABLED', false),
    'host' => env('F19_MEILI_HOST', env('MEILISEARCH_HOST', 'http://127.0.0.1:7700')),
    'index' => env('F19_MEILI_INDEX', 'farmacia19_public_products_v1'),
    'search_key' => env('F19_MEILI_SEARCH_KEY'),
    'index_key' => env('F19_MEILI_INDEX_KEY'),
    'max_candidates' => (int) env('F19_MEILI_MAX_CANDIDATES', 1000),
    'root_candidates' => (int) env('F19_MEILI_ROOT_CANDIDATES', 200),
];
