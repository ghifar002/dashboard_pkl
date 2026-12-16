@extends('layouts.app')

@section('title', 'Antrean Kerja')

@php
    $tabs = [
        'aktif' => 'Semua aktif',
        'revisi' => 'Revisi',
        'tinggi' => 'Prioritas tinggi',
        'mepet' => 'Mepet deadline',
        'menunggu' => 'Menunggu review',
        'selesai' => 'Selesai',
    ];

    $emptyText = [
        'aktif' => 'Tidak ada video di antrean. Tugas baru dari SVP akan muncul di sini.',
        'revisi' => 'Tidak ada video yang perlu direvisi.',
        'tinggi' => 'Tidak ada video berprioritas tinggi saat ini.',
        'mepet' => 'Tidak ada video yang deadline-nya dalam 2 hari ke depan.',
        'menunggu' => 'Tidak ada video yang sedang menunggu review SVP.',
        'selesai' => 'Belum ada video yang di-ACC.',
    ];

    $ranked = in_array($filter, ['aktif', 'revisi', 'tinggi', 'mepet'], true);
@endphp

@section('content')
    <section aria-label="Judul halaman" class="flex flex-col gap-1">
        <h1 class="font-headline text-headline-lg text-on-surface text-balance">Antrean Kerja</h1>
        <p class="font-body text-body-lg text-on-surface-variant text-pretty">
            Urutan disarankan: yang sudah terlambat, lalu prioritas tertinggi, lalu deadline terdekat. Kerjakan dari nomor 1.
        </p>
    </section>

    <section aria-label="Ringkasan" class="grid grid-cols-2 xl:grid-cols-4 gap-gutter-md">
        <x-stat-card label="Antrean aktif" :value="$kpi['aktif']" icon="video_library" tone="default" :href="route('dashboard', ['filter' => 'aktif'])" />
        <x-stat-card label="Perlu revisi" :value="$kpi['revisi']" icon="replay" tone="warning" :href="route('dashboard', ['filter' => 'revisi'])" />
        <x-stat-card label="Mepet deadline" :value="$kpi['mepet']" icon="alarm" :tone="$kpi['mepet'] > 0 ? 'danger' : 'default'" hint="Terlambat atau ≤ 2 hari" :href="route('dashboard', ['filter' => 'mepet'])" />
        <x-stat-card label="Selesai minggu ini" :value="$kpi['done_week']" icon="task_alt" tone="success" />
    </section>

    <article class="rounded-lg bg-surface-container border border-outline-variant p-gutter-lg flex flex-col gap-gutter-lg">
        <nav aria-label="Filter antrean" class="flex flex-wrap gap-2">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('dashboard', ['filter' => $key]) }}"
                   @if ($filter === $key) aria-current="page" @endif
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full font-label text-label-md transition-colors duration-state-change ease-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue {{ $filter === $key ? 'bg-primary text-on-primary' : 'bg-surface-container-high border border-outline-variant text-on-surface-variant hover:text-on-surface' }}">
                    {{ $label }}
                    <span class="tabular-nums opacity-80">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>

        @if ($videos->isEmpty())
            <x-empty-state icon="inbox" :title="$tabs[$filter].': kosong'">{{ $emptyText[$filter] }}</x-empty-state>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
                @foreach ($videos as $video)
                    <x-video-card :video="$video" :show-creator="true" :rank="$ranked ? $videos->firstItem() + $loop->index : null" />
                @endforeach
            </div>
        @endif

        <x-pagination :paginator="$videos" />
    </article>
@endsection
