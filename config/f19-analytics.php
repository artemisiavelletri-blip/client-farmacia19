<?php
return [
    'enabled' => env('F19_ANALYTICS_ENABLED', false),
    'personal_enabled' => env('F19_PERSONAL_STATISTICS_ENABLED', false),
    // Explicit, reviewed non-sensitive products: JSON mapping id => exact catalog name.
    // Unknown or changed names fail closed. No medications, supplements or health-related products.
    'personal_products' => json_decode((string)env('F19_PERSONAL_STATISTICS_PRODUCTS','{}'),true) ?: [],
    'personal_terms' => ['crema viso','crema mani','shampoo','bagnoschiuma','dentifricio','spazzolino','profumo','cosmetici'],
    'personal_version' => '2026-12-20.1',
    'personal_days' => 90,
];
