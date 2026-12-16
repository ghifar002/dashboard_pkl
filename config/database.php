<?php

return [

    'default' => env('DB_CONNECTION', 'pgsql'),

    'connections' => [

        // Dipakai untuk test otomatis (lihat phpunit.xml).
        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
            'busy_timeout' => null,
            'journal_mode' => null,
            'synchronous' => null,
        ],

        // Supabase = PostgreSQL.
        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'postgres'),
            'username' => env('DB_USERNAME', 'postgres'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'require'),
            // Transaction pooler Supabase (port 6543) tidak mendukung prepared statement.
            'options' => array_filter([
                PDO::ATTR_EMULATE_PREPARES => env('DB_EMULATE_PREPARES', false) ?: null,
                // Pakai ulang koneksi antar-request: menghemat jabat tangan SSL ke Supabase
                // yang terasa lambat kalau server database jauh dari server aplikasi.
                PDO::ATTR_PERSISTENT => env('DB_PERSISTENT', false) ?: null,
            ], fn ($v) => $v !== null),
        ],

    ],

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

];
