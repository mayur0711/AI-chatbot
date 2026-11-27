<?php

return [
    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ALLOWED_WIDGET_ORIGINS', 'https://thevisiontech.com'))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'Accept', 'Authorization', 'X-Visitor-Token'],

    'exposed_headers' => [],

    'max_age' => 3600,

    'supports_credentials' => false,
];
