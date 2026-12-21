# Deploy ke hosting (Render / layanan Docker lain)

Repo ini sudah punya `Dockerfile`. Hosting yang terhubung ke GitHub akan membangun ulang dan merilis setiap ada push ke `main`.

## Render (gratis)

1. Daftar di render.com dengan akun GitHub, lalu **New + > Web Service** dan pilih repo `ghifar002/dashboard_pkl`.
2. **Runtime/Language: Docker**, Branch: `main`, Instance type: **Free**.
3. Isi **Environment Variables** (jangan taruh rahasia di repo):

| Variabel | Nilai |
|---|---|
| `APP_NAME` | Dashboard PKL |
| `APP_ENV` | production |
| `APP_DEBUG` | false |
| `APP_KEY` | hasil `php artisan key:generate --show` di laptop (diawali `base64:`) |
| `APP_URL` | alamat dari Render, mis. `https://dashboard-pkl.onrender.com` |
| `APP_FORCE_HTTPS` | true |
| `APP_TIMEZONE` | Asia/Jakarta |
| `DB_CONNECTION` | pgsql |
| `DB_HOST` | host Session pooler Supabase |
| `DB_PORT` | 5432 |
| `DB_DATABASE` | postgres |
| `DB_USERNAME` | `postgres.<ref>` |
| `DB_PASSWORD` | password database Supabase |
| `DB_SSLMODE` | require |
| `SESSION_DRIVER` | database |
| `CACHE_STORE` | database |

4. **Create Web Service**. Setelah selesai, buka alamat Render. Kunjungan pertama setelah lama sepi bisa butuh sekitar 1 menit (paket gratis tidur).

## Catatan

- Sesi login disimpan di database karena disk di paket gratis hilang saat restart.
- Tabel dibuat lewat `php artisan migrate` dari laptop (sudah ada di Supabase), bukan otomatis saat deploy.
- Ganti isi `.env` lokal tetap dengan `APP_FORCE_HTTPS=false` dan `APP_URL=http://127.0.0.1:8000`.
