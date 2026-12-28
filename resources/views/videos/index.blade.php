@extends('layouts.app')

@section('title', 'Penjadwalan Video')

@php
    $priorityOptions = \App\Enums\Priority::options();
    // Lima tab status; jumlahnya dihitung di controller.
    $statusTabs = [
        'aktif' => 'Belum selesai',
        'menunggu_review' => 'Perlu direview',
        'revisi' => 'Sedang direvisi',
        'selesai' => 'Selesai',
        'semua' => 'Semua',
    ];
    $sortOptions = [
        'deadline_asc' => 'Tanggal terdekat',
        'deadline_desc' => 'Tanggal terjauh',
    ];

    $isFiltered = $filters['q'] !== '' || $filters['priority'] !== '' || $filters['status'] !== 'aktif' || $filters['sort'] !== 'deadline_asc';
@endphp

@section('content')
    <section aria-label="Judul halaman" class="flex flex-wrap items-start justify-between gap-gutter-md">
        <div class="flex flex-col gap-1 min-w-0">
            <h1 class="font-headline text-headline-lg text-on-surface text-balance">Penjadwalan Video</h1>
            <p class="font-body text-body-lg text-on-surface-variant text-pretty">
                Semua video terjadwal, per tanggal deadline. Begitu jadwal baru disimpan, tugas langsung masuk ke antrean editor.
            </p>
        </div>
        <x-button id="open-add-btn" icon="add" class="shrink-0" aria-haspopup="dialog">Tambah Jadwal</x-button>
    </section>

    {{-- Form tambah: jendela mengambang, latar belakang diredupkan --}}
    <dialog id="add-dialog" aria-labelledby="add-title"
            @if ($errors->hasAny(['title', 'brief', 'drive_link', 'priority', 'deadline'])) data-open-on-load @endif
            class="m-auto w-[min(44rem,calc(100vw-1.5rem))] max-h-[92vh] overflow-y-auto rounded-xl border border-outline-variant bg-surface-container p-0 text-on-surface shadow-2xl backdrop:bg-black/70 backdrop:backdrop-blur-sm">
        <div class="p-gutter-lg flex flex-col gap-gutter-lg">
            <header class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-electric-blue text-headline-md" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">add_circle</span>
                    <h2 id="add-title" class="font-headline text-headline-md text-on-surface">Tambah Data Jadwal</h2>
                </div>
                <button type="button" data-close-dialog aria-label="Tutup"
                        class="w-9 h-9 rounded-full flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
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

                <x-select name="priority" label="Prioritas" required :options="$priorityOptions" value="sedang" />

                <x-input name="drive_link" type="url" label="Link Bahan Mentah (opsional)" class="md:col-span-2"
                         placeholder="https://..."
                         hint="Isi bila bahan dikirim online (Google Drive, Dropbox, dll). Kalau bahan dikirim offline lewat SSD/flash disk, kosongkan." />

                <x-textarea name="brief" label="Briefing" required rows="3" class="md:col-span-2"
                            placeholder="Tuliskan arahan konsep, poin utama, durasi, dan catatan editing..." />

                <div class="md:col-span-2 flex justify-end pt-1">
                    <x-button type="submit" icon="send">Simpan &amp; Kirim ke Editor</x-button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- Daftar --}}
    <article class="rounded-lg bg-surface-container border border-outline-variant p-gutter-lg flex flex-col gap-gutter-lg">
        <header class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">calendar_month</span>
                <h2 class="font-headline text-headline-md text-on-surface">Daftar Video Terjadwal</h2>
            </div>
            <span id="video-count" role="status" class="inline-flex items-center px-3 py-1 rounded-full bg-primary-container text-on-primary-container font-label text-label-md tabular-nums shrink-0">
                {{ $videos->count() < $total ? $videos->count().' dari '.$total : $total }} Video
            </span>
        </header>

        <form id="filter-form" method="GET" action="{{ route('videos.index') }}" role="search" class="flex flex-col gap-3">
            <input type="hidden" name="status" value="{{ $filters['status'] }}">

            <div id="status-tabs" role="group" aria-label="Filter status" class="flex gap-2 overflow-x-auto pb-1 -mx-1 px-1">
                @foreach ($statusTabs as $key => $label)
                    @php $on = $filters['status'] === $key; @endphp
                    <button type="button" data-status-tab="{{ $key }}" aria-pressed="{{ $on ? 'true' : 'false' }}"
                            class="shrink-0 inline-flex items-center gap-2 px-3.5 py-2 rounded-full border font-label text-label-md transition-colors duration-state-change ease-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue {{ $on ? 'bg-primary text-on-primary border-transparent' : 'bg-surface-container-low border-outline text-on-surface-variant hover:text-on-surface hover:border-electric-blue' }}">
                        {{ $label }}
                        <span class="tabular-nums px-1.5 rounded-full {{ $on ? 'bg-white/20' : 'bg-surface-container-high' }}">{{ $tabCounts[$key] ?? 0 }}</span>
                    </button>
                @endforeach
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 items-end">
                <x-input name="q" label="Cari" :value="$filters['q']" :old="false" placeholder="Judul atau briefing..." class="xl:col-span-2" autocomplete="off" />
                <x-select name="prioritas" label="Prioritas" :options="$priorityOptions" placeholder="Semua prioritas" :value="$filters['priority']" :old="false" />
                <x-select name="urut" label="Urutkan" :options="$sortOptions" :value="$filters['sort']" :old="false" />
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
                    <span class="font-label text-label-md text-on-surface">Pilih semua yang tampil</span>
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
            <div id="list-region" tabindex="-1" class="flex flex-col gap-gutter-md outline-none transition-opacity duration-state-change ease-state-change">
                @if ($videos->isEmpty())
                    @if ($tabCounts['semua'] > 0 && ! $isFiltered)
                        <x-empty-state icon="inventory_2" title="Tidak ada video di tab ini">
                            Ada {{ $tabCounts['semua'] }} video di tab lain. Buka tab <strong>Semua</strong> atau <strong>Selesai</strong> untuk melihatnya.
                        </x-empty-state>
                    @else
                        <x-empty-state icon="search_off" :title="$isFiltered ? 'Tidak ada video yang cocok' : 'Belum ada video dijadwalkan'">
                            {{ $isFiltered ? 'Coba ubah kata kunci atau filter, atau reset filter.' : 'Klik Tambah Jadwal di kanan atas untuk menjadwalkan video pertama.' }}
                        </x-empty-state>
                    @endif
                @else
                    <x-date-board :count="$groups->count()">
                        @foreach ($groups as $date => $items)
                            @php $row = $totals->get($date); @endphp
                            <x-date-column :date="$date"
                                           :done="(int) ($row->done ?? 0)"
                                           :total="(int) ($row->total ?? $items->count())"
                                           :has-open="$items->contains(fn ($v) => $v->status !== \App\Enums\VideoStatus::Selesai)">
                                @foreach ($items as $video)
                                    <x-video-card :video="$video" :selectable="true" :show-date="false" />
                                @endforeach
                            </x-date-column>
                        @endforeach
                    </x-date-board>

                    @if ($nextLimit)
                        <div class="flex justify-center pt-1">
                            <x-button variant="secondary" icon="expand_more" data-more-url="{{ request()->fullUrlWithQuery(['batas' => $nextLimit]) }}">
                                Tampilkan lebih banyak ({{ $total - $videos->count() }} video lagi)
                            </x-button>
                        </div>
                    @endif
                @endif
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
                var newTabs = doc.getElementById('status-tabs');
                if (newTabs) document.getElementById('status-tabs').innerHTML = newTabs.innerHTML;
                var newReset = doc.getElementById('filter-reset-slot');
                if (newReset) resetSlot.innerHTML = newReset.innerHTML;

                history.replaceState(null, '', url);
                setMode(selectMode);
                window.initBoards(region);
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

        // Tab status: satu klik langsung menyaring.
        document.addEventListener('click', function (e) {
            var t = e.target.closest('[data-status-tab]');
            if (t) { form.elements['status'].value = t.getAttribute('data-status-tab'); apply(); return; }
            var more = e.target.closest('[data-more-url]');
            if (more) { e.preventDefault(); load(more.getAttribute('data-more-url')); }
        });

        // ---------- Jendela Tambah Jadwal ----------
        var dlg = document.getElementById('add-dialog');
        document.getElementById('open-add-btn').addEventListener('click', function () {
            if (!dlg.open) dlg.showModal();
        });
        dlg.addEventListener('click', function (e) {
            if (e.target === dlg || e.target.closest('[data-close-dialog]')) dlg.close();
        });
        if (dlg.hasAttribute('data-open-on-load')) dlg.showModal();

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
