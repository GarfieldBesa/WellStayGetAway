<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'storage/*', 'media/*', 'images/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter([
        env('FRONTEND_URL', 'http://localhost:5173'),
        env('APP_URL', 'https://wellstaygetaway.com'),
        'https://wellstaygetaway.com',
        'https://www.wellstaygetaway.com',
        'http://localhost:5173',
        'http://127.0.0.1:5173',
        'http://localhost:4173',
        'http://127.0.0.1:4173',
    ])),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];
