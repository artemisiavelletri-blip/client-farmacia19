<?php

return [
    // Enable only after verifying every tag and the privacy notice.
    // The existing container is intentionally disabled by default.
    'analytics_enabled' => env('F19_COOKIE_ANALYTICS_ENABLED', false),
    'gtm_id' => env('F19_COOKIE_GTM_ID', 'GTM-TFB6HTNV'),
    'version' => ('2026-12-17.1-' . (env('F19_COOKIE_ANALYTICS_ENABLED', false) ? 'stats' : 'technical')) . '-f19-anonymous-v1',
    'days' => 185,
    'receipt_days' => 365,
];
