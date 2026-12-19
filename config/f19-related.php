<?php

return [
    'enabled' => env('F19_RELATED_ENABLED', false),
    'live_enabled' => env('F19_RELATED_LIVE_ENABLED', false),
    'host' => env('F19_MEILI_HOST', env('MEILISEARCH_HOST', 'http://127.0.0.1:7700')),
    'index' => env('F19_RELATED_INDEX', 'farmacia19_related_products_v1'),
    'search_key' => env('F19_RELATED_SEARCH_KEY', env('F19_MEILI_SEARCH_KEY')),
    'index_key' => env('F19_RELATED_INDEX_KEY', env('F19_MEILI_INDEX_KEY')),
    'cache_seconds' => 120,
];
