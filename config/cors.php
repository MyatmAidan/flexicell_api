<?php

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_filter(explode(',', env('CORS_ALLOWED_ORIGINS', 'http://localhost:5173,http://localhost:3000'))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [
        'Authorization',
        'X-API-Token',
        'X-Requested-With',
        'Content-Type',
        'Accept',
        'X-Locale',
    ],

    'max_age' => env('CORS_MAX_AGE', 86400),

    'supports_credentials' => env('CORS_SUPPORTS_CREDENTIALS', true),

];
