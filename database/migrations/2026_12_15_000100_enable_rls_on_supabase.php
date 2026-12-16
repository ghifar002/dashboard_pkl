<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Supabase membuka semua tabel di schema "public" lewat REST API (PostgREST)
 * dengan kunci "anon". Aplikasi ini hanya mengakses database dari server Laravel,
 * jadi Row Level Security (RLS) diaktifkan TANPA policy: lewat API publik semua
 * data tertutup, sementara Laravel (role "postgres", pemilik tabel) tetap bisa baca/tulis.
 *
 * Hanya berjalan di PostgreSQL; dilewati di SQLite (test).
 */
return new class extends Migration
{
    private array $tables = [
        'users',
        'password_reset_tokens',
        'sessions',
        'cache',
        'cache_locks',
        'videos',
        'video_logs',
        'migrations',
    ];

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->tables as $table) {
            DB::statement('ALTER TABLE "'.$table.'" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->tables as $table) {
            DB::statement('ALTER TABLE "'.$table.'" DISABLE ROW LEVEL SECURITY');
        }
    }
};
