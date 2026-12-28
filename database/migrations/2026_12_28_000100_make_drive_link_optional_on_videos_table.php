<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Link bahan mentah menjadi opsional: bahan kadang dikirim offline (SSD/flash disk), kadang online.
 *
 * Aman dijalankan di database mana pun:
 * - kolom ada dan wajib diisi  -> dibuat boleh kosong (data lama tetap),
 * - kolom sudah terhapus       -> ditambahkan lagi sebagai boleh kosong.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('videos', 'drive_link')) {
            Schema::table('videos', function (Blueprint $table) {
                $table->string('drive_link', 500)->nullable()->change();
            });

            return;
        }

        Schema::table('videos', function (Blueprint $table) {
            $table->string('drive_link', 500)->nullable()->after('brief');
        });
    }

    public function down(): void
    {
        // Sengaja kosong: mengembalikan kolom menjadi wajib diisi bisa gagal bila sudah ada baris tanpa link.
    }
};
