<?php

return [
    'paths' => ['*'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    // Gunakan origin eksplisit agar kredensial (cookie) dapat dikirim dari SPA dev
    'allowed_origins' => [
        // Frontend dev servers
        'https://deploy-ecommerceapp-fe.rfqm.xyz',
        'http://localhost:3000',
        'http://127.0.0.1:3000',
        'http://localhost:3001',
        'http://127.0.0.1:3001',
        'http://localhost:3002',
        'http://127.0.0.1:3002',
        'http://localhost:3013',
        'http://127.0.0.1:3013',
    ],
    'allowed_origins_patterns' => ['#^https?://localhost(:\d+)?$#', '#^https://deploy-ecommerceapp-fe\.rfqm\.xyz$#'],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,
];
