<?php

namespace App\Providers;

use App\Enums\VideoStatus;
use App\Models\Video;
use App\Models\VideoLog;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // HTTPS dipaksa bila diminta lewat .env, atau otomatis saat permintaan datang lewat tunnel/proxy HTTPS
        // (header X-Forwarded-Proto). Akses langsung http://127.0.0.1:8000 tetap HTTP, jadi .env tidak perlu diubah-ubah.
        $viaHttpsProxy = ! $this->app->runningInConsole()
            && strtolower((string) request()->header('X-Forwarded-Proto')) === 'https';

        if (config('app.force_https') || $viaHttpsProxy) {
            URL::forceScheme('https');
        }

        if (($proxies = config('app.trusted_proxies')) && method_exists(TrustProxies::class, 'at')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', (string) $proxies)));
        }

        // Batasi percobaan login: 5 kali per menit per kombinasi email + IP.
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip());
        });

        // Lonceng notifikasi: jumlah video yang menunggu tindakan pengguna.
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $count = 0;
            $url = route('dashboard');

            if ($user?->isSvp()) {
                $count = Video::where('status', VideoStatus::MenungguReview->value)->count();
                $url = route('review.index');
            } elseif ($user?->isEditor()) {
                $count = Video::query()
                    ->whereIn('status', [VideoStatus::Baru->value, VideoStatus::Revisi->value])
                    ->count();
            }

            // Isi notifikasi: aktivitas terbaru dari orang lain.
            // Editor hanya satu, jadi keduanya melihat aktivitas semua video.
            $notifications = collect();
            if ($user) {
                $notifications = VideoLog::query()
                    ->with(['video:id,title', 'user:id,name'])
                    ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', '!=', $user->id))
                    ->latest()
                    ->orderByDesc('id')
                    ->limit(8)
                    ->get();
            }

            $view->with([
                'attentionCount' => $count,
                'attentionUrl' => $url,
                'notifications' => $notifications,
            ]);
        });
    }
}
