@extends('layouts.app')

@section('title', 'Penjadwalan Video')

@php
    $priorityOptions = \App\Enums\Priority::options();
    $statusOptions = ['aktif' => 'Belum selesai', 'semua' => 'Semua status'] + \App\Enums\VideoStatus::options();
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

        @if ($editors->isEmpty())
            <div role="alert" class="rounded-md bg-warning-container text-on-warning-container px-4 py-3 font-body text-body-md">
                Belum ada akun Editor. Buat akun Editor lebih dulu (lihat README, bagian "Akun pengguna") agar video bisa ditugaskan.
            </div>
        @endif

        <form method="POST" action="{{ route('videos.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
            @csrf

            <x-input name="title" label="Judul Video" required placeholder="Contoh: Review Produk Episode 02" maxlength="150" />

            <x-input name="deadline" type="date" label="Tanggal Deadline" required :value="today()->addDays(3)->toDateString()" min="{{ today()->toDateString() }}" />

            <x-select name="priority" label="Status Video — Prioritas" required :options="$priorityOptions" value="sedang" />

            <x-select name="assigned_to" label="Kirim ke Editor" required :options="$editors" placeholder="Pilih editor"
                      :value="$editors->count() === 1 ? $editors->keys()->first() : null" />

            <x-input name="drive_link" type="url" label="Bahan Video (Link Google Drive)" required class="md:col-span-2"
                     placeholder="https://drive.google.com/drive/folders/..."
                     hint="Pastikan akses link sudah dibagikan ke editor." />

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
            <span role="status" class="inline-flex items-center px-3 py-1 rounded-full bg-primary-container text-on-primary-container font-label text-label-md tabular-nums shrink-0">
                {{ $videos->total() }} Video
            </span>
        </header>

        <form method="GET" action="{{ route('videos.index') }}" role="search" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-6 gap-3 items-end">
            <x-input name="q" label="Cari" :value="$filters['q']" :old="false" placeholder="Judul atau briefing..." class="xl:col-span-2" />
            <x-select name="status" label="Status" :options="$statusOptions" :value="$filters['status']" :old="false" />
            <x-select name="prioritas" label="Prioritas" :options="$priorityOptions" placeholder="Semua prioritas" :value="$filters['priority']" :old="false" />
            <x-select name="urut" label="Urutkan" :options="$sortOptions" :value="$filters['sort']" :old="false" />
            <x-select name="per" label="Per halaman" :options="$perOptions" :value="$filters['per']" :old="false" />

            <div class="sm:col-span-2 xl:col-span-6 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <x-button type="submit" size="sm" icon="search">Terapkan</x-button>
                    @if ($isFiltered)
                        <x-button size="sm" variant="ghost" icon="restart_alt" :href="route('videos.index')">Reset</x-button>
                    @endif
                </div>
                <x-button id="toggle-select-mode-btn" size="sm" variant="secondary" icon="check_box" aria-pressed="false">Pilih</x-button>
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

        @if ($videos->isEmpty())
            <x-empty-state icon="search_off" :title="$isFiltered ? 'Tidak ada video yang cocok' : 'Belum ada video dijadwalkan'">
                {{ $isFiltered ? 'Coba ubah kata kunci atau filter, atau reset filter.' : 'Isi form di atas untuk menjadwalkan video pertama.' }}
            </x-empty-state>
        @else
            <div id="schedule-list" class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
                @foreach ($videos as $video)
                    <x-video-card :video="$video" :selectable="true" :show-editor="true" />
                @endforeach
            </div>
        @endif

        <x-pagination :paginator="$videos" />
    </article>
@endsection

@push('scripts')
<script>
    (function () {
        var list = document.getElementById('schedule-list');
        if (!list) return;

        var toggleBtn = document.getElementById('toggle-select-mode-btn');
        var cancelBtn = document.getElementById('cancel-select-mode-btn');
        var bar = document.getElementById('bulk-bar');
        var deleteBtn = document.getElementById('bulk-delete-btn');
        var countText = document.getElementById('selected-count-text');
        var selectAll = document.getElementById('select-all-checkbox');

        function boxes() { return Array.prototype.slice.call(list.querySelectorAll('.bulk-cb')); }

        function update() {
            var all = boxes();
            var n = all.filter(function (c) { return c.checked; }).length;
            countText.textContent = n + ' dipilih';
            deleteBtn.disabled = n === 0;
            selectAll.checked = n > 0 && n === all.length;
        }

        function setMode(on) {
            list.classList.toggle('select-mode', on);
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

        list.addEventListener('change', function (e) {
            if (e.target.classList.contains('bulk-cb')) update();
        });

        // Di mode Pilih, klik kartu = centang/hapus centang.
        list.addEventListener('click', function (e) {
            if (!list.classList.contains('select-mode')) return;
            var inner = e.target.closest('a, input, button');
            if (inner && !inner.classList.contains('card-link')) return;
            var card = e.target.closest('article');
            var box = card ? card.querySelector('.bulk-cb') : null;
            if (box) { box.checked = !box.checked; update(); e.preventDefault(); }
        });
    })();
</script>
@endpush
