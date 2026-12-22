<?php

$envOrigins = array_filter(
    array_map(
        static fn (string $origin): string => rtrim(trim($origin), '/'),
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))
    )
);

$frontendUrl = rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/');

$localOrigins = env('APP_ENV', 'local') !== 'production'
    ? ['http://localhost:3000', 'http://127.0.0.1:3000']
    : [];

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'storage/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_unique(array_filter([
        $frontendUrl,
        ...$envOrigins,
        ...$localOrigins,
    ]))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];
