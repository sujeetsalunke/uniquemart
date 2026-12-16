<?php

return [
    'paths' => ['api/public/*'],

    'allowed_methods' => ['GET', 'POST', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('WEBSITE_ALLOWED_ORIGINS', 'https://uniqueworldmart.com,http://localhost:3000,http://127.0.0.1:3000'))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'Accept', 'X-Website-Token'],

    'exposed_headers' => [],

    'max_age' => 3600,

    'supports_credentials' => false,
];
