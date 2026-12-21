<?php
return [
    'enabled' => env('F19_ANALYTICS_ENABLED', false),
    'personal_enabled' => env('F19_PERSONAL_STATISTICS_ENABLED', false),
    // New scope; previous grants never authorise the expanded catalog.
    'personal_version' => '2026-12-21.1',
    'personal_days' => 90,
];
