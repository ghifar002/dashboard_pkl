@php
    $user = auth()->user();

    $nav = $user->isSvp()
        ? [
            ['route' => 'dashboard', 'match' => ['dashboard'], 'icon' => 'home', 'label' => 'Dashboard'],
            ['route' => 'videos.index', 'match' => ['videos.index', 'videos.show'], 'icon' => 'calendar_month', 'label' => 'Penjadwalan'],
            ['route' => 'review.index', 'match' => ['review.index'], 'icon' => 'rate_review', 'label' => 'Review', 'badge' => $attentionCount ?? 0],
            ['route' => 'users.index', 'match' => ['users.index'], 'icon' => 'group', 'label' => 'Pengguna'],
        ]
        : [
            ['route' => 'dashboard', 'match' => ['dashboard', 'videos.show'], 'icon' => 'video_library', 'label' => 'Antrean Kerja'],
            ['route' => 'sent', 'match' => ['sent'], 'icon' => 'outbox', 'label' => 'Terkirim'],
        ];

    $linkBase = 'flex items-center gap-3 px-4 py-2.5 rounded-full font-label text-label-lg transition-all duration-state-change ease-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue';
@endphp
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>
    @include('layouts.partials.head')
</head>
<body class="bg-surface text-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:px-4 focus:py-2 focus:rounded-full focus:bg-primary focus:text-on-primary">Lewati ke konten utama</a>

    <div class="min-h-screen flex">
        <div id="sidebar-backdrop" class="fixed inset-0 z-30 bg-black/50 lg:hidden" hidden></div>

        {{-- Sidebar --}}
        <aside id="sidebar" aria-label="Menu samping"
               class="fixed inset-y-0 left-0 z-40 w-60 -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen shrink-0 bg-surface-container-low border-r border-outline-variant flex flex-col justify-between p-gutter-md overflow-y-auto transition-transform duration-surface-enter ease-surface-enter">
            <div class="flex flex-col gap-gutter-lg">
                <div class="flex items-center gap-3 px-2 pt-1">
                    <div class="logo-glow w-9 h-9 rounded-md bg-primary flex items-center justify-center text-on-primary shrink-0">
                        <span class="material-symbols-outlined text-headline-md" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">fast_forward</span>
                    </div>
                    <span class="font-title text-title-md text-on-surface leading-tight text-balance">{{ config('app.name') }}</span>
                </div>

                <nav aria-label="Navigasi utama" class="flex flex-col gap-1.5">
                    @foreach ($nav as $item)
                        @php $active = request()->routeIs(...$item['match']); @endphp
                        <a href="{{ route($item['route']) }}"
                           @if ($active) aria-current="page" @endif
                           class="{{ $linkBase }} {{ $active ? 'bg-primary text-on-primary' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface hover:translate-x-0.5' }}">
                            <span class="material-symbols-outlined text-title-lg" @if ($active) style="font-variation-settings: 'FILL' 1;" @endif aria-hidden="true">{{ $item['icon'] }}</span>
                            <span>{{ $item['label'] }}</span>
                            @if (($item['badge'] ?? 0) > 0)
                                <span class="ml-auto inline-flex items-center justify-center min-w-[22px] h-[22px] px-1.5 rounded-full font-label text-label-sm tabular-nums {{ $active ? 'bg-on-primary text-primary' : 'bg-error text-on-error' }}">
                                    {{ $item['badge'] }}<span class="sr-only"> menunggu review</span>
                                </span>
                            @endif
                        </a>
                    @endforeach

                    <div class="border-t border-outline-variant my-2"></div>

                    @php $settingsActive = request()->routeIs('settings'); @endphp
                    <a href="{{ route('settings') }}"
                       @if ($settingsActive) aria-current="page" @endif
                       class="{{ $linkBase }} {{ $settingsActive ? 'bg-primary text-on-primary' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-title-lg" aria-hidden="true">settings</span>
                        <span>Pengaturan</span>
                    </a>
                </nav>
            </div>

            <div class="flex flex-col gap-3 pt-4 border-t border-outline-variant">
                <div class="flex items-center gap-3 px-1">
                    <div class="w-10 h-10 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center font-label text-label-lg shrink-0" aria-hidden="true">{{ $user->initials() }}</div>
                    <div class="min-w-0">
                        <p class="font-title text-title-md text-on-surface truncate">{{ $user->name }}</p>
                        <p class="font-body text-body-sm text-on-surface-variant">{{ $user->role->label() }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-button type="submit" variant="secondary" icon="logout" class="w-full !rounded-md">Keluar</x-button>
                </form>
            </div>
        </aside>

        {{-- Area utama --}}
        <div class="flex-1 min-w-0 flex flex-col">
            <header class="sticky top-0 z-20 px-gutter-lg py-gutter-md flex items-center justify-between gap-gutter-md border-b border-outline-variant/60 bg-surface/70 backdrop-blur-md">
                <button id="sidebar-toggle" type="button" aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu"
                        class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-full bg-surface-container border border-outline-variant text-on-surface-variant hover:text-on-surface focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue">
                    <span class="material-symbols-outlined text-title-lg" aria-hidden="true">menu</span>
                </button>

                <div class="flex items-center gap-3 shrink-0 ml-auto">
                    @include('layouts.partials.notification-bell')

                    <div role="group" aria-label="Pengaturan tema" class="inline-flex items-center gap-1 p-1 rounded-full bg-surface-container border border-outline-variant">
                        <button id="theme-light-btn" type="button" aria-label="Mode terang" aria-pressed="false"
                                class="w-8 h-8 rounded-full flex items-center justify-center text-on-surface-variant transition-colors duration-state-change ease-state-change hover:text-on-surface aria-pressed:bg-surface-container-high aria-pressed:text-warm-orange">
                            <span class="material-symbols-outlined text-title-lg" aria-hidden="true">light_mode</span>
                        </button>
                        <button id="theme-dark-btn" type="button" aria-label="Mode gelap" aria-pressed="true"
                                class="w-8 h-8 rounded-full flex items-center justify-center text-on-surface-variant transition-colors duration-state-change ease-state-change hover:text-on-surface aria-pressed:bg-surface-container-high aria-pressed:text-on-surface">
                            <span class="material-symbols-outlined text-title-lg" aria-hidden="true">dark_mode</span>
                        </button>
                    </div>
                </div>
            </header>

            <main id="main" class="flex-1 p-gutter-lg flex flex-col gap-gutter-lg max-w-[1440px] w-full mx-auto">
                <x-flash />
                @yield('content')
            </main>
        </div>
    </div>

    <script>
        (function () {
            var root = document.documentElement;
            var lightBtn = document.getElementById('theme-light-btn');
            var darkBtn = document.getElementById('theme-dark-btn');

            function syncTheme() {
                var dark = root.classList.contains('dark');
                lightBtn.setAttribute('aria-pressed', String(!dark));
                darkBtn.setAttribute('aria-pressed', String(dark));
            }
            function setTheme(theme) {
                root.classList.toggle('dark', theme === 'dark');
                try { localStorage.setItem('theme', theme); } catch (e) {}
                syncTheme();
                document.dispatchEvent(new Event('themechange'));
            }
            lightBtn.addEventListener('click', function () { setTheme('light'); });
            darkBtn.addEventListener('click', function () { setTheme('dark'); });
            syncTheme();

            // Sidebar mobile
            var sidebar = document.getElementById('sidebar');
            var backdrop = document.getElementById('sidebar-backdrop');
            var toggle = document.getElementById('sidebar-toggle');

            function openSidebar() {
                sidebar.classList.remove('-translate-x-full');
                backdrop.hidden = false;
                toggle.setAttribute('aria-expanded', 'true');
            }
            function closeSidebar() {
                sidebar.classList.add('-translate-x-full');
                backdrop.hidden = true;
                toggle.setAttribute('aria-expanded', 'false');
            }
            toggle.addEventListener('click', function () {
                toggle.getAttribute('aria-expanded') === 'true' ? closeSidebar() : openSidebar();
            });
            backdrop.addEventListener('click', closeSidebar);
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeSidebar(); });
        })();
    </script>
    <script>
        // Kunci tombol kirim setelah form dikirim, supaya tidak terkirim dua kali saat koneksi lambat.
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (e.defaultPrevented || form.id === 'filter-form') return;
            // Ditunda agar nilai tombol (mis. action=acc) tetap ikut terkirim.
            setTimeout(function () {
                form.querySelectorAll('button[type="submit"], button:not([type])').forEach(function (b) {
                    b.disabled = true;
                    b.classList.add('opacity-60', 'cursor-wait');
                });
            }, 0);
        });
        // Tombol Kembali di browser memulihkan halaman dari cache: aktifkan lagi tombolnya.
        window.addEventListener('pageshow', function (e) {
            if (!e.persisted) return;
            document.querySelectorAll('button.cursor-wait').forEach(function (b) {
                b.disabled = false;
                b.classList.remove('opacity-60', 'cursor-wait');
            });
        });
    </script>
    <script>
        // Tautan dengan data-swap="id-elemen": ganti isi elemen itu tanpa memuat ulang seluruh halaman.
        document.addEventListener('click', function (e) {
            var a = e.target.closest('a[data-swap]');
            if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
            var region = document.getElementById(a.getAttribute('data-swap'));
            if (!region) return;
            e.preventDefault();

            var url = a.href;
            region.setAttribute('aria-busy', 'true');
            region.classList.add('opacity-40');
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }, credentials: 'same-origin' })
                .then(function (res) { if (!res.ok || res.redirected) throw new Error('bad'); return res.text(); })
                .then(function (html) {
                    var fresh = new DOMParser().parseFromString(html, 'text/html').getElementById(region.id);
                    if (!fresh) throw new Error('no region');
                    region.innerHTML = fresh.innerHTML;
                    history.replaceState(null, '', url);
                    region.removeAttribute('aria-busy');
                    region.classList.remove('opacity-40');
                    if (window.initBoards) window.initBoards(region);
                    region.dispatchEvent(new CustomEvent('swapped', { bubbles: true }));
                })
                .catch(function () { window.location.href = url; });
        });
    </script>
    <script>
        // Papan per tanggal: tombol geser dan keterangan rentang kolom yang terlihat.
        (function () {
            function state(root) {
                var b = root.querySelector('[data-board]');
                if (!b) return;
                var prev = root.querySelector('[data-board-nav="-1"]');
                var next = root.querySelector('[data-board-nav="1"]');
                var range = root.querySelector('[data-board-range]');
                prev.disabled = b.scrollLeft <= 4;
                next.disabled = b.scrollLeft + b.clientWidth >= b.scrollWidth - 4;

                var box = b.getBoundingClientRect();
                var first = -1, last = -1;
                Array.prototype.forEach.call(b.children, function (col, i) {
                    var r = col.getBoundingClientRect();
                    if (r.right > box.left + 8 && r.left < box.right - 8) { if (first < 0) first = i; last = i; }
                });
                if (range && first >= 0) {
                    range.textContent = 'Tanggal ' + (first + 1) + (last > first ? '–' + (last + 1) : '') + ' dari ' + b.children.length;
                }
            }
            window.initBoards = function (scope) {
                (scope || document).querySelectorAll('[data-board-root]').forEach(function (root) {
                    var b = root.querySelector('[data-board]');
                    if (b && !b.dataset.bound) {
                        b.dataset.bound = '1';
                        b.addEventListener('scroll', function () { state(root); }, { passive: true });
                    }
                    state(root);
                });
            };
            document.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-board-nav]');
                if (!btn) return;
                var b = btn.closest('[data-board-root]').querySelector('[data-board]');
                b.scrollBy({ left: Number(btn.getAttribute('data-board-nav')) * (b.clientWidth + 16), behavior: 'smooth' });
            });
            window.addEventListener('resize', function () { window.initBoards(document); });
            document.addEventListener('DOMContentLoaded', function () { window.initBoards(document); });
        })();
    </script>
    @stack('scripts')
</body>
</html>
