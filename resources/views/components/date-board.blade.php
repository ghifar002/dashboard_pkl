@props([
    'count' => 0,            // jumlah kolom tanggal
    'id' => 'schedule-list',
])

@php
    $navBtn = 'w-9 h-9 rounded-full flex items-center justify-center bg-surface-container-high border border-outline-variant text-on-surface-variant transition-colors duration-state-change ease-state-change hover:text-on-surface hover:border-electric-blue disabled:opacity-40 disabled:cursor-not-allowed focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue';
@endphp

{{-- Papan per tanggal: tiga kolom terlihat sekaligus, sisanya digeser ke samping (logika geser ada di layout: initBoards). --}}
<div data-board-root class="flex flex-col gap-gutter-md">
    <div class="flex items-center justify-between gap-3">
        <p data-board-range aria-live="polite" class="font-body text-body-sm text-on-surface-variant tabular-nums">{{ $count }} tanggal</p>
        <div class="flex items-center gap-2">
            <button type="button" data-board-nav="-1" class="{{ $navBtn }}">
                <span class="material-symbols-outlined text-title-lg" aria-hidden="true">chevron_left</span>
                <span class="sr-only">Tanggal sebelumnya</span>
            </button>
            <button type="button" data-board-nav="1" class="{{ $navBtn }}">
                <span class="material-symbols-outlined text-title-lg" aria-hidden="true">chevron_right</span>
                <span class="sr-only">Tanggal berikutnya</span>
            </button>
        </div>
    </div>

    <div id="{{ $id }}" data-board tabindex="0" aria-label="Papan per tanggal. Geser ke samping untuk tanggal lainnya."
         class="flex items-start gap-gutter-md overflow-x-auto snap-x snap-mandatory pb-3 scroll-smooth rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue">
        {{ $slot }}
    </div>
</div>
