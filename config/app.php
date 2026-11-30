<?php

return [
    'name' => env('APP_NAME', 'Sportmaat'), 'env' => env('APP_ENV', 'production'), 'debug' => (bool) env('APP_DEBUG', false), 'url' => env('APP_URL', 'https://sportapp.sitenomads.nl'), 'timezone' => env('APP_TIMEZONE', 'Europe/Amsterdam'), 'locale' => 'nl', 'fallback_locale' => 'en', 'faker_locale' => 'nl_NL', 'key' => env('APP_KEY'), 'cipher' => 'AES-256-CBC',
    'maintenance' => ['driver' => env('APP_MAINTENANCE_DRIVER', 'file'), 'store' => env('APP_MAINTENANCE_STORE', 'database')],
];
