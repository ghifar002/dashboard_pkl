@extends('layouts.app')

@section('title', 'Terkirim')

@php
    $tabs = [
        'menunggu' => 'Menunggu review',
        'selesai' => 'Selesai (30 hari)',
    ];

    $emptyText = [
        'menunggu' => 'Tidak ada video yang sedang menunggu review SVP.',
        'selesai' => 'Belum ada video yang di-ACC dalam 30 hari terakhir.',
    ];
@endphp

@section('content')
    <section aria-label="Judul halaman" class="flex flex-col gap-1">
        <h1 class="font-headline text-headline-lg text-on-surface text-balance">Terkirim</h1>
        <p class="font-body text-body-lg text-on-surface-variant text-pretty">
            Video yang sudah Anda kirim: yang masih menunggu keputusan SVP, dan yang sudah di-ACC.
        </p>
    </section>

    <div id="sent-region" class="flex flex-col gap-gutter-md transition-opacity duration-state-change ease-state-change">
        <nav aria-label="Filter terkirim" class="flex flex-wrap gap-2">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('sent', ['filter' => $key]) }}" data-swap="sent-region"
                   @if ($filter === $key) aria-current="page" @endif
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full font-label text-label-md transition-colors duration-state-change ease-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue {{ $filter === $key ? 'bg-primary text-on-primary' : 'bg-surface-container-high border border-outline-variant text-on-surface-variant hover:text-on-surface' }}">
                    {{ $label }}
                    <span class="tabular-nums opacity-80">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>

        @if ($videos->isEmpty())
            <article class="rounded-lg bg-surface-container border border-outline-variant p-gutter-lg">
                <x-empty-state icon="outbox" :title="$tabs[$filter].': kosong'">{{ $emptyText[$filter] }}</x-empty-state>
            </article>
        @else
            <x-date-board id="sent-board" :count="$groups->count()">
                @foreach ($groups as $date => $items)
                    @php $row = $totals->get($date); @endphp
                    <x-date-column :date="$date"
                                   :done="(int) ($row->done ?? 0)"
                                   :total="(int) ($row->total ?? $items->count())"
                                   :has-open="$items->contains(fn ($v) => $v->status !== \App\Enums\VideoStatus::Selesai)">
                        @foreach ($items as $video)
                            <x-video-card :video="$video" :show-date="false" />
                        @endforeach
                    </x-date-column>
                @endforeach
            </x-date-board>
        @endif
    </div>
@endsection
