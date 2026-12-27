<?php

$configuredOrigins = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env(
        'FRONTEND_URLS',
        'http://localhost:5173,http://127.0.0.1:5173,https://piovera-cosmatics.vercel.app,https://piovera-admin-panel.vercel.app'
    ))
)));

$configuredOriginPatterns = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env('FRONTEND_URL_PATTERNS', ''))
)));

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $configuredOrigins ?: ['*'],

    'allowed_origins_patterns' => $configuredOriginPatterns,

    'allowed_headers' => ['*'],

    'exposed_headers' => ['Content-Disposition', 'X-Exported-Count'],

    'max_age' => 0,

    'supports_credentials' => true,

];
