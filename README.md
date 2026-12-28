# Dashboard PKL — Koordinasi Editing Video (SVP ↔ Editor)

Aplikasi web (Laravel + Supabase PostgreSQL) untuk menggantikan koordinasi lewat grup WhatsApp.
SVP menjadwalkan video, Editor mengerjakan, SVP me-review (revisi / ACC) — semua tercatat.

## Masalah yang diselesaikan

| Sebelumnya (WhatsApp) | Sekarang |
|---|---|
| Editor bingung video mana yang prioritas | Antrean kerja diurutkan otomatis: **terlambat → prioritas tertinggi → deadline terdekat**, bernomor 1, 2, 3 |
| Tidak tahu mana yang mepet deadline | Label "Terlambat 2 hari", "Deadline hari ini/besok", filter **Mepet deadline** |
| SVP tidak bisa memantau progres | Bagian **Laporan** di Dashboard: dikirim / di-ACC / revisi / belum beres, **per hari & per minggu**, total & per editor, plus grafik |
| Catatan revisi tenggelam di chat | Setiap perubahan status punya **catatan** dan tersimpan di riwayat video |

## Alur kerja

```
SVP jadwalkan ──▶ baru ──▶ dikerjakan ──▶ menunggu_review ──▶ selesai (ACC)
(judul, deadline,            (Editor)        (Editor kirim       ▲
 briefing, link bahan (opsional),              link hasil edit)   │
 prioritas, editor)                │                │
                                   └──── revisi ◀───┘  (SVP minta revisi, catatan wajib)
```

- **Prioritas**: Tinggi / Sedang / Rendah.
- **SVP juga bisa mengelola pengguna** (menu *Pengguna*): menambah Editor atau SVP baru dan menghapus akun yang sudah tidak dipakai. Video dan riwayatnya tetap ada setelah akun dihapus.
- **Editor**: melihat antrean sendiri, klik *Mulai Kerjakan*, lalu *Kirim untuk Review* (link hasil edit wajib, catatan opsional).
- **SVP**: *Minta Revisi* (catatan wajib) atau *ACC* (catatan opsional).
- Semua transisi dicek di server (`app/Services/VideoWorkflow.php`) dan aman dari klik ganda.

## Halaman

| Peran | Halaman |
|---|---|
| SVP | Dashboard (yang perlu tindakan + laporan per hari/minggu), Review (ACC/revisi per tanggal), Penjadwalan (tambah + daftar dengan cari/filter/urut/paginasi/hapus massal), Detail video, Progres |
| Editor | Antrean Kerja (filter: aktif, revisi, prioritas tinggi, mepet deadline, menunggu review, selesai), Detail video |
| Keduanya | Pengaturan (ganti kata sandi), mode gelap/terang, lonceng jumlah video yang menunggu tindakan |

## Teknologi

- PHP 8.2+, Laravel 12, Blade
- Database: Supabase (PostgreSQL) lewat driver `pgsql`; sesi & cache disimpan di database
- Tampilan: Tailwind (CDN), Chart.js (CDN), font Plus Jakarta Sans & Material Symbols — mengikuti desain Stitch
- Test: PHPUnit (SQLite in-memory)

## Menjalankan di komputer lokal

Prasyarat: PHP 8.2+ (ekstensi `pdo_pgsql`, `mbstring`, `xml`, `curl`), Composer, akun Supabase.

```bash
git clone https://github.com/ghifar002/dashboard_pkl.git
cd dashboard_pkl

composer install
cp .env.example .env
php artisan key:generate
```

### 1. Siapkan Supabase

1. Buat project di [supabase.com](https://supabase.com).
2. Buka project → tombol **Connect** → salin detail koneksi.
3. Isi bagian database di `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=aws-0-xxx.pooler.supabase.com   # host dari Supabase
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.PROJECT_REF        # untuk pooler, formatnya postgres.<project-ref>
DB_PASSWORD=password_database_anda
DB_SSLMODE=require
```

Catatan koneksi (cek juga panel **Connect** karena Supabase bisa mengubahnya):

- **Session pooler (port 5432)** cocok untuk lokal dan migrasi, dan bekerja di jaringan IPv4.
- **Direct connection** hanya IPv6 kecuali memakai add-on IPv4 dari Supabase.
- **Transaction pooler (port 6543)** cocok untuk hosting serverless, tetapi isi `DB_EMULATE_PREPARES=true`.

### 2. Buat tabel & akun awal

```bash
php artisan migrate
php artisan db:seed
```

`db:seed` membuat akun **SVP** dan **Editor** dari nilai `SEED_*` di `.env`. Jika password dikosongkan,
password acak dibuat dan **ditampilkan sekali** di terminal — catat lalu ganti lewat menu Pengaturan.

Ingin mencoba dengan data contoh (jangan di production)?

```bash
php artisan db:seed --class=DemoSeeder
```

### 3. Jalankan

```bash
php artisan serve
```

Buka <http://localhost:8000> dan masuk dengan akun dari langkah 2.

## Akun pengguna

Untuk saat ini hanya ada dua peran dan akun dibuat lewat seeder / Tinker. Menambah editor baru:

```bash
php artisan tinker
>>> App\Models\User::create(['name' => 'Budi', 'email' => 'budi@contoh.com', 'password' => 'password-kuat', 'role' => App\Enums\Role::Editor]);
```

Video bisa ditugaskan ke editor mana pun lewat dropdown **Kirim ke Editor** di form jadwal.

## Menjalankan test

```bash
composer test
```

Test memakai SQLite in-memory (tidak menyentuh Supabase). Mencakup alur status, validasi form,
hak akses per peran, urutan prioritas, laporan progres, dan render semua halaman.

## Keamanan

- Kata sandi di-hash (bcrypt); login dibatasi 5 percobaan/menit per email+IP.
- Akses dicek di dua lapis: middleware peran (`role:svp` / `role:editor`) dan `VideoPolicy`
  (Editor hanya melihat & mengerjakan video yang ditugaskan kepadanya).
- Link hasil edit harus **https**. Link bahan mentah bersifat **opsional** (bahan kadang dikirim offline lewat SSD/flash disk) dan, bila diisi, harus http/https.
- Migrasi mengaktifkan **Row Level Security** di semua tabel Supabase tanpa policy, sehingga data
  tidak bisa dibaca lewat REST API publik Supabase. Laravel tetap bisa akses karena memakai role
  `postgres` (pemilik tabel). **Jangan** memakai role database lain tanpa `BYPASSRLS`, dan
  **jangan** menaruh kunci `anon`/`service_role` Supabase di front-end — aplikasi ini tidak memerlukannya.
- Jangan commit file `.env`. Di production set `APP_ENV=production`, `APP_DEBUG=false`,
  `APP_FORCE_HTTPS=true`, dan ganti semua password awal.

## Hosting

Laravel butuh server PHP 8.2+, jadi **Vercel/Netlify biasa tidak cocok**. Pilihan umum:

| Opsi | Cocok untuk | Catatan |
|---|---|---|
| Hosting cPanel / shared hosting (mis. Niagahoster, Hostinger) | Biaya rendah, mudah | Pastikan PHP 8.2+, ekstensi `pdo_pgsql`, akses Composer/SSH; arahkan *document root* ke folder `public/` |
| VPS (mis. DigitalOcean, Biznet Gio) + Nginx | Kontrol penuh | Perlu setup server sendiri |
| PaaS berbasis container (Railway, Render, Fly.io) | Deploy dari GitHub | Perlu `Dockerfile` (belum disertakan), set `TRUSTED_PROXIES=*` dan `LOG_STACK=stderr` |

Langkah umum di server: `composer install --no-dev --optimize-autoloader`, isi `.env`, `php artisan key:generate`,
`php artisan migrate --force`, `php artisan db:seed`, `php artisan config:cache && php artisan route:cache && php artisan view:cache`.

Pastikan folder `storage/` dan `bootstrap/cache/` bisa ditulis oleh web server.

## Catatan pengembangan

- Tailwind dan Chart.js dimuat dari CDN agar tanpa langkah build. Untuk production berskala besar,
  pertimbangkan pindah ke Vite + Tailwind build.
- Zona waktu aplikasi: `Asia/Jakarta`. "Hari ini" dan "minggu ini" (Senin–Minggu) mengikuti WIB.
- Ide lanjutan: manajemen akun lewat UI, notifikasi email/WhatsApp, upload lampiran, komentar per video,
  ekspor laporan progres ke CSV.
