<?php
return [
    'name' => env('APP_NAME', 'Souq Arwahil'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => (string) env('APP_URL', ''),
    'timezone' => 'Africa/Nouakchott',
    'upload_max_bytes' => 5 * 1024 * 1024,
    'per_page' => 12,
];
