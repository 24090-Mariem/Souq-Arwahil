<?php
return [
    'host' => (string) env('DB_HOST', '127.0.0.1'),
    'port' => (int) env('DB_PORT', 3306),
    'database' => (string) env('DB_DATABASE', 'souq_arwahil'),
    'username' => (string) env('DB_USERNAME', 'root'),
    'password' => (string) (env('DB_PASSWORD', '') ?? ''),
    // Ancienne base (lecture seule, utilisée uniquement par bin/migrate-legacy.php)
    'legacy_database' => (string) env('LEGACY_DB_DATABASE', 'marchee_locale'),
];
