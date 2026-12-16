<?php

return [

    'name' => env('APP_NAME', 'Dashboard PKL'),

    'env' => env('APP_ENV', 'production'),

    'debug' => (bool) env('APP_DEBUG', false),

    'url' => env('APP_URL', 'http://localhost'),

    'force_https' => (bool) env('APP_FORCE_HTTPS', false),

    // Di balik reverse proxy (Railway, Render, Nginx): "*" atau daftar IP dipisah koma.
    // Kosongkan jika server langsung diakses publik (mencegah header X-Forwarded-* dipalsukan).
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    // Waktu tampil & tersimpan mengikuti WIB agar "hari ini" dan deadline konsisten.
    'timezone' => 'Asia/Jakarta',

    'locale' => env('APP_LOCALE', 'id'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'id_ID'),

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
