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
        if (config('app.force_https')) {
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
                $url = route('videos.index', ['status' => VideoStatus::MenungguReview->value]);
            } elseif ($user?->isEditor()) {
                $count = Video::where('assigned_to', $user->id)
                    ->whereIn('status', [VideoStatus::Baru->value, VideoStatus::Revisi->value])
                    ->count();
            }

            // Isi notifikasi: aktivitas terbaru dari orang lain.
            // SVP melihat semua video, Editor hanya video yang ditugaskan kepadanya.
            $notifications = collect();
            if ($user) {
                $notifications = VideoLog::query()
                    ->with(['video:id,title', 'user:id,name'])
                    ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', '!=', $user->id))
                    ->when($user->isEditor(), fn ($q) => $q->whereHas('video', fn ($v) => $v->where('assigned_to', $user->id)))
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
