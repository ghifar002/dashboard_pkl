@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $isDay = $period === 'hari';
    $rangeLabel = $isDay
        ? $report['start']->translatedFormat('l, d F Y')
        : $report['start']->translatedFormat('d M').' – '.$report['end']->translatedFormat('d M Y');

    $weekFirst = $report['series'][0]['date'];
    $weekLast = $report['series'][6]['date'];
    $weekLabel = $weekFirst->translatedFormat('d M').' – '.$weekLast->translatedFormat('d M Y');

    $isCurrent = today()->between($report['start'], $report['end']);
    $periodNoun = $isDay ? 'hari' : 'minggu';

    $pill = 'inline-flex items-center px-4 py-1.5 rounded-full font-label text-label-md transition-colors duration-state-change ease-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue';
    $circle = 'w-9 h-9 rounded-full bg-surface-container-high border border-outline-variant flex items-center justify-center text-on-surface-variant hover:text-on-surface transition-colors duration-state-change ease-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue';
    $card = 'rounded-lg bg-surface-container border border-outline-variant p-gutter-lg flex flex-col gap-gutter-md';
@endphp

@section('content')
    <section aria-label="Judul halaman" class="flex flex-col gap-1">
        <h1 class="font-headline text-headline-lg text-on-surface text-balance">Dashboard</h1>
        <p class="font-body text-body-lg text-on-surface-variant text-pretty">
            {{ now()->translatedFormat('l, d F Y') }} · yang perlu Anda tindak sekarang, dan laporan kerja editor.
        </p>
    </section>

    {{-- Perlu tindakan sekarang (selalu kondisi terkini, tidak terpengaruh periode laporan) --}}
    <section aria-label="Perlu tindakan" class="grid grid-cols-1 sm:grid-cols-3 gap-gutter-md">
        <x-stat-card label="Perlu direview" :value="$attention['review']" icon="rate_review" :tone="$attention['review'] > 0 ? 'info' : 'default'" hint="Menunggu keputusan Anda"
                     :href="route('review.index')" />
        <x-stat-card label="Terlambat" :value="$attention['overdue']" icon="alarm" :tone="$attention['overdue'] > 0 ? 'danger' : 'default'" hint="Lewat deadline, belum di-ACC"
                     :href="route('videos.index', ['status' => 'aktif'])" />
        <x-stat-card label="Mepet deadline" :value="$attention['soon']" icon="schedule" :tone="$attention['soon'] > 0 ? 'warning' : 'default'" hint="Deadline hari ini sampai 2 hari lagi"
                     :href="route('videos.index', ['status' => 'aktif'])" />
    </section>

    {{-- Laporan per hari / minggu: berganti periode tanpa memuat ulang halaman --}}
    <div id="report-region" class="flex flex-col gap-gutter-lg transition-opacity duration-state-change ease-state-change">
        <section aria-label="Periode laporan" class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">monitoring</span>
                <h2 class="font-headline text-headline-md text-on-surface">Laporan kerja editor</h2>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div role="group" aria-label="Jenis periode" class="inline-flex items-center gap-1 p-1 rounded-full bg-surface-container border border-outline-variant">
                    <a href="{{ route('dashboard', ['periode' => 'hari', 'tanggal' => $anchor->toDateString()]) }}" data-swap="report-region"
                       @if ($isDay) aria-current="page" @endif
                       class="{{ $pill }} {{ $isDay ? 'bg-primary text-on-primary' : 'text-on-surface-variant hover:text-on-surface' }}">Per Hari</a>
                    <a href="{{ route('dashboard', ['periode' => 'minggu', 'tanggal' => $anchor->toDateString()]) }}" data-swap="report-region"
                       @if (! $isDay) aria-current="page" @endif
                       class="{{ $pill }} {{ ! $isDay ? 'bg-primary text-on-primary' : 'text-on-surface-variant hover:text-on-surface' }}">Per Minggu</a>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ route('dashboard', ['periode' => $period, 'tanggal' => $prev]) }}" data-swap="report-region" class="{{ $circle }}">
                        <span class="material-symbols-outlined text-title-lg" aria-hidden="true">chevron_left</span>
                        <span class="sr-only">{{ ucfirst($periodNoun) }} sebelumnya</span>
                    </a>
                    <span class="font-title text-title-md text-on-surface tabular-nums min-w-[10rem] text-center" aria-live="polite">{{ $rangeLabel }}</span>
                    <a href="{{ route('dashboard', ['periode' => $period, 'tanggal' => $next]) }}" data-swap="report-region" class="{{ $circle }}">
                        <span class="material-symbols-outlined text-title-lg" aria-hidden="true">chevron_right</span>
                        <span class="sr-only">{{ ucfirst($periodNoun) }} berikutnya</span>
                    </a>
                    @unless ($isCurrent)
                        <a href="{{ route('dashboard', ['periode' => $period]) }}" data-swap="report-region"
                           class="inline-flex items-center px-3.5 py-1.5 rounded-full bg-surface-container-high border border-outline text-on-surface font-label text-label-md hover:border-electric-blue focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue">{{ $isDay ? 'Hari ini' : 'Minggu ini' }}</a>
                    @endunless
                </div>
            </div>
        </section>

        <section aria-label="Ringkasan periode" class="grid grid-cols-2 xl:grid-cols-4 gap-gutter-md">
            <x-stat-card label="Dikirim ke review" :value="$report['kpi']['submitted']" icon="send" tone="info" hint="Oleh editor" />
            <x-stat-card label="Di-ACC" :value="$report['kpi']['approved']" icon="task_alt" tone="success" hint="Selesai" />
            <x-stat-card label="Revisi diminta" :value="$report['kpi']['revisions']" icon="replay" tone="warning" />
            <x-stat-card label="Belum beres" :value="$report['kpi']['unfinished']" icon="pending_actions" tone="default" :hint="'Deadline di '.$periodNoun.' ini'" />
        </section>

        {{-- Grafik mingguan --}}
        <article class="{{ $card }}">
            <header class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">bar_chart</span>
                    <h2 class="font-headline text-headline-md text-on-surface">Aktivitas per hari</h2>
                </div>
                <span class="font-body text-body-sm text-on-surface-variant tabular-nums">Minggu {{ $weekLabel }}</span>
            </header>

            <div class="grid grid-cols-1 xl:grid-cols-5 gap-gutter-lg">
                <div class="xl:col-span-3 relative h-64" data-chart="{{ json_encode($chart) }}">
                    <canvas id="week-chart" role="img" aria-label="Grafik batang per hari: video dikirim, di-ACC, dan deadline yang belum beres. Data lengkap ada di tabel di samping.">
                        Grafik tidak dapat ditampilkan. Lihat tabel di samping.
                    </canvas>
                </div>

                <div class="xl:col-span-2 overflow-x-auto">
                    <table class="w-full text-left">
                        <caption class="sr-only">Rincian per hari</caption>
                        <thead>
                            <tr class="border-b border-outline-variant">
                                <th scope="col" class="py-2 pr-3 font-label text-label-md text-on-surface-variant">Hari</th>
                                <th scope="col" class="py-2 px-2 font-label text-label-md text-on-surface-variant text-right">Dikirim</th>
                                <th scope="col" class="py-2 px-2 font-label text-label-md text-on-surface-variant text-right">Di-ACC</th>
                                <th scope="col" class="py-2 pl-2 font-label text-label-md text-on-surface-variant text-right">Belum beres</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['series'] as $row)
                                <tr class="border-b border-outline-variant last:border-b-0 {{ $row['date']->isToday() ? 'bg-primary-container/40' : '' }}">
                                    <th scope="row" class="py-2 pr-3 font-body text-body-md text-on-surface font-normal whitespace-nowrap">{{ $row['full'] }}</th>
                                    <td class="py-2 px-2 font-mono text-mono-sm text-on-surface text-right tabular-nums">{{ $row['submitted'] }}</td>
                                    <td class="py-2 px-2 font-mono text-mono-sm text-on-surface text-right tabular-nums">{{ $row['approved'] }}</td>
                                    <td class="py-2 pl-2 font-mono text-mono-sm text-on-surface text-right tabular-nums">{{ $row['unfinished'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <p class="font-body text-body-sm text-on-surface-variant">"Belum beres" = video yang deadline-nya jatuh di hari itu dan belum di-ACC (kondisi saat halaman dibuka).</p>
        </article>

        {{-- Per editor: hanya berguna kalau editornya lebih dari satu --}}
        @if ($report['editors']->count() > 1)
        <article class="{{ $card }}">
            <header class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">groups</span>
                <h2 class="font-headline text-headline-md text-on-surface">Per editor ({{ $rangeLabel }})</h2>
            </header>

            @if ($report['editors']->isEmpty())
                <x-empty-state icon="person_off" title="Belum ada akun Editor" />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <caption class="sr-only">Rekap per editor pada periode terpilih</caption>
                        <thead>
                            <tr class="border-b border-outline-variant">
                                <th scope="col" class="py-2 pr-3 font-label text-label-md text-on-surface-variant">Editor</th>
                                <th scope="col" class="py-2 px-3 font-label text-label-md text-on-surface-variant text-right">Dikirim</th>
                                <th scope="col" class="py-2 px-3 font-label text-label-md text-on-surface-variant text-right">Di-ACC</th>
                                <th scope="col" class="py-2 px-3 font-label text-label-md text-on-surface-variant text-right">Revisi</th>
                                <th scope="col" class="py-2 pl-3 font-label text-label-md text-on-surface-variant text-right">Belum beres</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['editors'] as $row)
                                <tr class="border-b border-outline-variant last:border-b-0">
                                    <th scope="row" class="py-2.5 pr-3 font-title text-title-md text-on-surface">{{ $row['editor']->name }}</th>
                                    <td class="py-2.5 px-3 font-mono text-mono-sm text-on-surface text-right tabular-nums">{{ $row['submitted'] }}</td>
                                    <td class="py-2.5 px-3 font-mono text-mono-sm text-on-surface text-right tabular-nums">{{ $row['approved'] }}</td>
                                    <td class="py-2.5 px-3 font-mono text-mono-sm text-on-surface text-right tabular-nums">{{ $row['revisions'] }}</td>
                                    <td class="py-2.5 pl-3 font-mono text-mono-sm text-on-surface text-right tabular-nums">{{ $row['unfinished'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </article>
        @endif

        {{-- Daftar video --}}
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-gutter-lg">
            <article class="{{ $card }}">
                <header class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">pending_actions</span>
                    <h2 class="font-headline text-headline-md text-on-surface">Belum beres</h2>
                </header>

                @if ($report['due']->isEmpty() && $report['overdue']->isEmpty())
                    <x-empty-state icon="done_all" title="Semuanya beres">Tidak ada video yang jatuh tempo atau terlambat untuk periode ini.</x-empty-state>
                @else
                    @if ($report['overdue']->isNotEmpty())
                        <div>
                            <h3 class="font-label text-label-md text-error mb-1">Terlambat (deadline sebelum {{ $periodNoun }} ini) · {{ $report['overdue']->count() }}</h3>
                            <ul>
                                @foreach ($report['overdue'] as $video)
                                    <x-video-row :video="$video" />
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($report['due']->isNotEmpty())
                        <div>
                            <h3 class="font-label text-label-md text-on-surface-variant mb-1">Deadline {{ $periodNoun }} ini · {{ $report['due']->count() }}</h3>
                            <ul>
                                @foreach ($report['due'] as $video)
                                    <x-video-row :video="$video" />
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endif
            </article>

            <article class="{{ $card }}">
                <header class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">task_alt</span>
                    <h2 class="font-headline text-headline-md text-on-surface">Sudah beres (di-ACC)</h2>
                </header>

                @if ($report['done']->isEmpty())
                    <x-empty-state icon="hourglass_empty" title="Belum ada yang di-ACC">Video yang di-ACC pada periode ini akan muncul di sini.</x-empty-state>
                @else
                    <ul>
                        @foreach ($report['done'] as $video)
                            <x-video-row :video="$video" :show-status="false" :meta="'di-ACC '.$video->completed_at->translatedFormat('d M, H:i')" />
                        @endforeach
                    </ul>
                @endif
            </article>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.js"></script>
<script>
    (function () {
        var chart = null;

        function color(name) {
            var v = getComputedStyle(document.documentElement).getPropertyValue('--' + name).trim();
            return 'rgb(' + v.split(/\s+/).join(',') + ')';
        }

        function build() {
            var el = document.getElementById('week-chart');
            if (chart) { chart.destroy(); chart = null; }
            if (!el || !window.Chart) return;

            var data = JSON.parse(el.parentNode.getAttribute('data-chart'));
            var text = color('on-surface-variant');
            var grid = color('outline-variant');

            chart = new Chart(el, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [
                        { label: 'Dikirim ke review', data: data.submitted, backgroundColor: color('primary'), borderRadius: 4 },
                        { label: 'Di-ACC', data: data.approved, backgroundColor: color('success'), borderRadius: 4 },
                        { label: 'Deadline belum beres', data: data.unfinished, backgroundColor: color('warning'), borderRadius: 4 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { labels: { color: text, boxWidth: 12 } } },
                    scales: {
                        x: { ticks: { color: text }, grid: { display: false } },
                        y: { beginAtZero: true, ticks: { color: text, precision: 0 }, grid: { color: grid } }
                    }
                }
            });
        }

        build();
        document.addEventListener('themechange', build);
        // Setelah laporan diganti periodenya (data-swap), gambar ulang grafik.
        document.addEventListener('swapped', build);
    })();
</script>
@endpush
