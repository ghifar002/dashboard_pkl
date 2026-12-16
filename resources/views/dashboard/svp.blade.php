@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <section aria-label="Judul halaman" class="flex flex-col gap-1">
        <h1 class="font-headline text-headline-lg text-on-surface text-balance">Dashboard</h1>
        <p class="font-body text-body-lg text-on-surface-variant text-pretty">
            {{ now()->translatedFormat('l, d F Y') }} · ringkasan pekerjaan tim editing.
        </p>
    </section>

    <section aria-label="Ringkasan" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-gutter-md">
        <x-stat-card label="Perlu direview" :value="$kpi['review']" icon="rate_review" tone="info" hint="Menunggu keputusan Anda"
                     :href="route('videos.index', ['status' => 'menunggu_review'])" />
        <x-stat-card label="Sedang dikerjakan" :value="$kpi['working']" icon="edit" tone="default" hint="Baru + dikerjakan"
                     :href="route('videos.index', ['status' => 'aktif'])" />
        <x-stat-card label="Dalam revisi" :value="$kpi['revision']" icon="replay" tone="warning" hint="Dikembalikan ke editor"
                     :href="route('videos.index', ['status' => 'revisi'])" />
        <x-stat-card label="Terlambat" :value="$kpi['overdue']" icon="alarm" :tone="$kpi['overdue'] > 0 ? 'danger' : 'default'" hint="Lewat deadline, belum di-ACC"
                     :href="route('videos.index', ['status' => 'aktif', 'urut' => 'deadline_asc'])" />
        <x-stat-card label="Selesai minggu ini" :value="$kpi['done_week']" icon="task_alt" tone="success" hint="Sudah di-ACC"
                     :href="route('videos.index', ['status' => 'selesai', 'urut' => 'terbaru'])" />
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-gutter-lg">
        <div class="xl:col-span-2 flex flex-col gap-gutter-lg">
            <article class="rounded-lg bg-surface-container border border-outline-variant p-gutter-lg flex flex-col gap-gutter-md">
                <header class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">rate_review</span>
                        <h2 class="font-headline text-headline-md text-on-surface">Menunggu review Anda</h2>
                    </div>
                    @if ($kpi['review'] > count($awaiting))
                        <a href="{{ route('videos.index', ['status' => 'menunggu_review']) }}" class="font-label text-label-md text-on-primary-container hover:underline">Lihat semua ({{ $kpi['review'] }})</a>
                    @endif
                </header>

                @if ($awaiting->isEmpty())
                    <x-empty-state icon="done_all" title="Tidak ada yang menunggu review">
                        Hasil edit yang dikirim editor akan muncul di sini.
                    </x-empty-state>
                @else
                    <ul>
                        @foreach ($awaiting as $video)
                            <x-video-row :video="$video" :show-status="false" :meta="$video->submitted_at ? 'dikirim '.$video->submitted_at->diffForHumans() : null">
                                <x-button size="sm" icon="rate_review" :href="route('videos.show', $video)">Review</x-button>
                            </x-video-row>
                        @endforeach
                    </ul>
                @endif
            </article>

            <article class="rounded-lg bg-surface-container border border-outline-variant p-gutter-lg flex flex-col gap-gutter-md">
                <header class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">schedule</span>
                        <h2 class="font-headline text-headline-md text-on-surface">Di tangan editor, paling mendesak</h2>
                    </div>
                    <a href="{{ route('videos.index') }}" class="font-label text-label-md text-on-primary-container hover:underline">Semua jadwal</a>
                </header>

                @if ($urgent->isEmpty())
                    <x-empty-state icon="video_library" title="Belum ada video di antrean editor">
                        Jadwalkan video baru lewat menu Penjadwalan.
                    </x-empty-state>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
                        @foreach ($urgent as $video)
                            <x-video-card :video="$video" :show-editor="true" />
                        @endforeach
                    </div>
                @endif
            </article>
        </div>

        <div class="flex flex-col gap-gutter-lg">
            <article class="rounded-lg bg-surface-container border border-outline-variant p-gutter-lg flex flex-col gap-gutter-md">
                <header class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">today</span>
                    <h2 class="font-headline text-headline-md text-on-surface">Hari ini</h2>
                </header>

                <dl class="flex flex-col">
                    @foreach ([
                        ['Dikirim ke review', $today['kpi']['submitted']],
                        ['Di-ACC', $today['kpi']['approved']],
                        ['Revisi diminta', $today['kpi']['revisions']],
                        ['Deadline hari ini, belum beres', $today['kpi']['unfinished']],
                        ['Terlambat', $today['kpi']['overdue']],
                    ] as [$label, $number])
                        <div class="flex items-center justify-between gap-3 py-2.5 border-t first:border-t-0 border-outline-variant">
                            <dt class="font-body text-body-md text-on-surface-variant">{{ $label }}</dt>
                            <dd class="font-title text-title-lg text-on-surface tabular-nums">{{ $number }}</dd>
                        </div>
                    @endforeach
                </dl>

                <x-button variant="secondary" icon="bar_chart" :href="route('progress')">Lihat progres lengkap</x-button>
            </article>

            <article class="rounded-lg bg-surface-container border border-outline-variant p-gutter-lg flex flex-col gap-gutter-md">
                <header class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">history</span>
                    <h2 class="font-headline text-headline-md text-on-surface">Aktivitas terbaru</h2>
                </header>

                @if ($activity->isEmpty())
                    <x-empty-state icon="history" title="Belum ada aktivitas" />
                @else
                    <ul class="flex flex-col">
                        @foreach ($activity as $log)
                            <li class="py-2.5 border-t first:border-t-0 border-outline-variant">
                                <p class="font-body text-body-md text-on-surface text-pretty">
                                    <span class="font-semibold">{{ $log->user?->name ?? 'Pengguna' }}</span>
                                    {{ $log->from_status === null ? 'menjadwalkan' : 'mengubah ke "'.$log->to_status->label().'"' }}
                                    @if ($log->video)
                                        <a href="{{ route('videos.show', $log->video) }}" class="text-on-primary-container hover:underline">{{ $log->video->title }}</a>
                                    @endif
                                </p>
                                <p class="font-body text-body-sm text-on-surface-variant">{{ $log->created_at->diffForHumans() }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </article>
        </div>
    </div>
@endsection
