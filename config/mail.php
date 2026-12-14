<?php
return [
    'driver' => (string) env('MAIL_DRIVER', 'log'),
    'host' => (string) env('MAIL_HOST', ''),
    'port' => (int) env('MAIL_PORT', 587),
    'username' => (string) (env('MAIL_USERNAME', '') ?? ''),
    'password' => (string) (env('MAIL_PASSWORD', '') ?? ''),
    'encryption' => (string) env('MAIL_ENCRYPTION', 'tls'),
    'ca_file' => (string) (env('MAIL_CA_FILE', '') ?? ''),
    'from_address' => (string) env('MAIL_FROM_ADDRESS', 'no-reply@localhost'),
    'from_name' => (string) env('MAIL_FROM_NAME', 'Souq Arwahil'),
];
