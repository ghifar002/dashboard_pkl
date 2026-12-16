@extends('layouts.app')

@section('title', 'Penjadwalan Video')

@php
    $priorityOptions = \App\Enums\Priority::options();
    // Cukup lima pilihan yang benar-benar dipakai SVP.
    $statusOptions = [
        'aktif' => 'Belum selesai',
        'menunggu_review' => 'Perlu direview',
        'revisi' => 'Sedang direvisi',
        'selesai' => 'Selesai',
        'semua' => 'Semua',
    ];
    $sortOptions = [
        'deadline_asc' => 'Deadline terdekat',
        'deadline_desc' => 'Deadline terjauh',
        'prioritas_desc' => 'Prioritas tertinggi',
        'prioritas_asc' => 'Prioritas terendah',
        'terbaru' => 'Terbaru dibuat',
    ];
    $perOptions = [4 => '4', 8 => '8', 12 => '12', 24 => '24'];

    $isFiltered = $filters['q'] !== '' || $filters['priority'] !== '' || $filters['status'] !== 'aktif' || $filters['sort'] !== 'deadline_asc';
@endphp

@section('content')
    <section aria-label="Judul halaman" class="flex flex-col gap-1">
        <h1 class="font-headline text-headline-lg text-on-surface text-balance">Penjadwalan Video</h1>
        <p class="font-body text-body-lg text-on-surface-variant text-pretty">
            Tambahkan rencana produksi video beserta briefing, tenggat waktu, dan prioritas. Begitu disimpan, tugas langsung masuk ke antrean editor.
        </p>
    </section>

    {{-- Form tambah --}}
    <article class="rounded-lg bg-surface-container border border-outline-variant p-gutter-lg flex flex-col gap-gutter-lg">
        <header class="flex items-center gap-2.5">
            <span class="material-symbols-outlined text-electric-blue text-headline-md" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">add_circle</span>
            <h2 class="font-headline text-headline-md text-on-surface">Tambah Data Jadwal</h2>
        </header>

        @unless ($hasEditor)
            <div role="alert" class="rounded-md bg-warning-container text-on-warning-container px-4 py-3 font-body text-body-md">
                Belum ada akun Editor. Buat akun Editor lebih dulu (lihat README, bagian "Akun pengguna") agar video bisa masuk ke antrean editor.
            </div>
        @endunless

        <form method="POST" action="{{ route('videos.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
            @csrf

            <x-input name="title" label="Judul Video" required placeholder="Contoh: Review Produk Episode 02" maxlength="150" />

            <x-input name="deadline" type="date" label="Tanggal Deadline" required :value="today()->addDays(3)->toDateString()" min="{{ today()->toDateString() }}" />

            <x-select name="priority" label="Status Video — Prioritas" required :options="$priorityOptions" value="sedang" />

            <x-input name="drive_link" type="url" label="Bahan Video (Link)" required class="md:col-span-2"
                     placeholder="https://..."
                     hint="Link dari mana saja (Google Drive, Dropbox, dll). Pastikan akses sudah dibagikan ke editor." />

            <x-textarea name="brief" label="Briefing" required rows="3" class="md:col-span-2"
                        placeholder="Tuliskan arahan konsep, poin utama, durasi, dan catatan editing..." />

            <div class="md:col-span-2 flex justify-end pt-1">
                <x-button type="submit" icon="send">Simpan &amp; Kirim ke Editor</x-button>
            </div>
        </form>
    </article>

    {{-- Daftar --}}
    <article class="rounded-lg bg-surface-container border border-outline-variant p-gutter-lg flex flex-col gap-gutter-lg">
        <header class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">calendar_month</span>
                <h2 class="font-headline text-headline-md text-on-surface">Daftar Video Terjadwal</h2>
            </div>
            <span id="video-count" role="status" class="inline-flex items-center px-3 py-1 rounded-full bg-primary-container text-on-primary-container font-label text-label-md tabular-nums shrink-0">
                {{ $videos->total() }} Video
            </span>
        </header>

        <form id="filter-form" method="GET" action="{{ route('videos.index') }}" role="search" class="flex flex-col gap-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-6 gap-3 items-end">
                <x-input name="q" label="Cari" :value="$filters['q']" :old="false" placeholder="Judul atau briefing..." class="xl:col-span-2" autocomplete="off" />
                <x-select name="status" label="Status" :options="$statusOptions" :value="$filters['status']" :old="false" />
                <x-select name="prioritas" label="Prioritas" :options="$priorityOptions" placeholder="Semua prioritas" :value="$filters['priority']" :old="false" />
                <x-select name="urut" label="Urutkan" :options="$sortOptions" :value="$filters['sort']" :old="false" />
                <x-select name="per" label="Per halaman" :options="$perOptions" :value="$filters['per']" :old="false" />
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div id="filter-reset-slot" class="min-h-9 flex items-center">
                    @if ($isFiltered)
                        <x-button size="sm" variant="ghost" icon="restart_alt" :href="route('videos.index')" data-reset-filters>Reset filter</x-button>
                    @endif
                </div>
                <div class="flex items-center gap-2">
                    {{-- Tanpa JavaScript, filter tetap bisa dipakai lewat tombol ini. --}}
                    <noscript><x-button type="submit" size="sm" icon="search">Terapkan</x-button></noscript>
                    <x-button id="toggle-select-mode-btn" size="sm" variant="secondary" icon="check_box" aria-pressed="false">Pilih</x-button>
                </div>
            </div>
        </form>

        {{-- Bilah hapus massal (muncul saat mode Pilih aktif) --}}
        <div id="bulk-bar" hidden class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                    <input id="select-all-checkbox" type="checkbox" class="w-4 h-4 rounded border-outline bg-surface-container-low accent-primary cursor-pointer">
                    <span class="font-label text-label-md text-on-surface">Pilih semua di halaman ini</span>
                </label>
                <span id="selected-count-text" class="font-body text-body-sm text-on-surface-variant tabular-nums" aria-live="polite">0 dipilih</span>
            </div>
            <form id="bulk-form" method="POST" action="{{ route('videos.bulk-destroy') }}" class="flex items-center gap-2"
                  onsubmit="return confirm('Hapus video terpilih? Riwayat dan catatannya ikut terhapus dan tidak bisa dikembalikan.')">
                @csrf
                @method('DELETE')
                <x-button id="cancel-select-mode-btn" size="sm" variant="ghost">Batal</x-button>
                <x-button id="bulk-delete-btn" type="submit" size="sm" variant="danger" icon="delete" disabled>Hapus Terpilih</x-button>
            </form>
        </div>

        <div class="relative">
            <div id="list-region" tabindex="-1" class="flex flex-col gap-gutter-lg outline-none transition-opacity duration-state-change ease-state-change">
                @if ($videos->isEmpty())
                    <x-empty-state icon="search_off" :title="$isFiltered ? 'Tidak ada video yang cocok' : 'Belum ada video dijadwalkan'">
                        {{ $isFiltered ? 'Coba ubah kata kunci atau filter, atau reset filter.' : 'Isi form di atas untuk menjadwalkan video pertama.' }}
                    </x-empty-state>
                @else
                    <div id="schedule-list" class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
                        @foreach ($videos as $video)
                            <x-video-card :video="$video" :selectable="true" />
                        @endforeach
                    </div>
                @endif

                <x-pagination :paginator="$videos" />
            </div>

            {{-- Animasi loading saat filter diterapkan --}}
            <div id="list-loading" hidden class="absolute inset-x-0 top-24 z-20 flex flex-col items-center gap-2 pointer-events-none">
                <div role="status" class="flex flex-col items-center gap-2 px-5 py-4 rounded-lg bg-surface-container border border-outline-variant shadow-xl">
                    <span class="block w-9 h-9 rounded-full border-4 border-primary/25 border-t-primary animate-spin motion-reduce:animate-none" aria-hidden="true"></span>
                    <span class="font-label text-label-md text-on-surface-variant">Memuat...</span>
                </div>
            </div>
        </div>
    </article>
@endsection

@push('scripts')
<script>
    (function () {
        var form = document.getElementById('filter-form');
        var region = document.getElementById('list-region');
        var loading = document.getElementById('list-loading');
        var countBadge = document.getElementById('video-count');
        var resetSlot = document.getElementById('filter-reset-slot');
        var toggleBtn = document.getElementById('toggle-select-mode-btn');
        var cancelBtn = document.getElementById('cancel-select-mode-btn');
        var bar = document.getElementById('bulk-bar');
        var deleteBtn = document.getElementById('bulk-delete-btn');
        var countText = document.getElementById('selected-count-text');
        var selectAll = document.getElementById('select-all-checkbox');
        var selectMode = false;

        // ---------- Mode Pilih (hapus massal) ----------
        function list() { return region.querySelector('#schedule-list'); }
        function boxes() { return Array.prototype.slice.call(region.querySelectorAll('.bulk-cb')); }

        function update() {
            var all = boxes();
            var n = all.filter(function (c) { return c.checked; }).length;
            countText.textContent = n + ' dipilih';
            deleteBtn.disabled = n === 0;
            selectAll.checked = n > 0 && n === all.length;
        }

        function setMode(on) {
            selectMode = on;
            var l = list();
            if (l) l.classList.toggle('select-mode', on);
            bar.hidden = !on;
            toggleBtn.setAttribute('aria-pressed', String(on));
            boxes().forEach(function (c) { c.hidden = !on; if (!on) c.checked = false; });
            update();
        }

        toggleBtn.addEventListener('click', function () { setMode(bar.hidden); });
        cancelBtn.addEventListener('click', function () { setMode(false); });

        selectAll.addEventListener('change', function () {
            boxes().forEach(function (c) { c.checked = selectAll.checked; });
            update();
        });

        region.addEventListener('change', function (e) {
            if (e.target.classList.contains('bulk-cb')) update();
        });

        // Di mode Pilih, klik kartu = centang/hapus centang.
        region.addEventListener('click', function (e) {
            if (!selectMode || !list()) return;
            var inner = e.target.closest('a, input, button');
            if (inner && !inner.classList.contains('card-link')) return;
            var card = e.target.closest('article');
            var box = card ? card.querySelector('.bulk-cb') : null;
            if (box) { box.checked = !box.checked; update(); e.preventDefault(); }
        });

        // ---------- Filter langsung, tanpa muat ulang halaman ----------
        var controller = null;
        var timer = null;

        function currentUrl() {
            var params = new URLSearchParams(new FormData(form));
            Array.from(params.keys()).forEach(function (k) { if (params.get(k) === '') params.delete(k); });
            var qs = params.toString();
            return form.getAttribute('action') + (qs ? '?' + qs : '');
        }

        function load(url, opts) {
            opts = opts || {};
            if (controller) controller.abort();
            controller = new AbortController();
            region.setAttribute('aria-busy', 'true');
            region.classList.add('opacity-40');
            loading.hidden = false;

            fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                credentials: 'same-origin',
                signal: controller.signal
            }).then(function (res) {
                if (!res.ok || res.redirected) throw new Error('bad response');
                return res.text();
            }).then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var newRegion = doc.getElementById('list-region');
                if (!newRegion) throw new Error('no region');

                region.innerHTML = newRegion.innerHTML;
                var newCount = doc.getElementById('video-count');
                if (newCount) countBadge.textContent = newCount.textContent;
                var newReset = doc.getElementById('filter-reset-slot');
                if (newReset) resetSlot.innerHTML = newReset.innerHTML;

                history.replaceState(null, '', url);
                setMode(selectMode);
                region.removeAttribute('aria-busy');
                region.classList.remove('opacity-40');
                loading.hidden = true;
                if (opts.focusList) { region.focus({ preventScroll: true }); region.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
            }).catch(function (err) {
                if (err && err.name === 'AbortError') return;
                window.location.href = url; // cadangan: muat halaman biasa
            });
        }

        function apply() { clearTimeout(timer); load(currentUrl()); }

        form.addEventListener('change', function (e) {
            if (e.target.tagName === 'SELECT') apply();
        });
        form.addEventListener('input', function (e) {
            if (e.target.name === 'q') { clearTimeout(timer); timer = setTimeout(apply, 300); }
        });
        form.addEventListener('submit', function (e) { e.preventDefault(); apply(); });

        // Paginasi tanpa muat ulang.
        region.addEventListener('click', function (e) {
            var a = e.target.closest('nav[aria-label="Paginasi"] a');
            if (!a) return;
            e.preventDefault();
            load(a.getAttribute('href'), { focusList: true });
        });

        // Reset filter.
        document.addEventListener('click', function (e) {
            var r = e.target.closest('[data-reset-filters]');
            if (!r) return;
            e.preventDefault();
            form.elements['q'].value = '';
            form.elements['status'].value = 'aktif';
            form.elements['prioritas'].value = '';
            form.elements['urut'].value = 'deadline_asc';
            apply();
        });

        update();
    })();
</script>
@endpush
