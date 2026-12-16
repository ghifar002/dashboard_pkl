@props([
    'date',            // Y-m-d
    'done' => 0,
    'total' => 0,
    'hasOpen' => true, // masih ada video yang belum selesai di tanggal ini
])

@php
    $day = \Illuminate\Support\Carbon::parse($date);
    $today = now()->toDateString();
    $tomorrow = now()->addDay()->toDateString();

    if ($date < $today && $hasOpen) {
        $tag = ['Terlambat', 'bg-error text-on-error'];
    } elseif ($date === $today) {
        $tag = ['Hari ini', 'bg-primary text-on-primary'];
    } elseif ($date === $tomorrow) {
        $tag = ['Besok', 'bg-warning-container text-on-warning-container'];
    } else {
        $tag = null;
    }
@endphp

{{-- Satu kolom tanggal deadline pada papan (dipakai di Penjadwalan dan Review). --}}
<section aria-labelledby="col-{{ $date }}"
         class="snap-start shrink-0 basis-[88%] md:basis-[calc((100%-1rem)/2)] xl:basis-[calc((100%-2rem)/3)] min-w-0 rounded-lg bg-surface-container-low border border-outline-variant flex flex-col">
    <header class="flex items-center justify-between gap-2 px-gutter-md py-3 border-b border-outline-variant">
        <div class="min-w-0">
            <h3 id="col-{{ $date }}" class="font-title text-title-md text-on-surface">{{ $day->translatedFormat('l') }}</h3>
            <p class="font-mono text-mono-sm text-on-surface-variant tabular-nums">{{ $day->translatedFormat('d M Y') }}</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            @if ($tag)
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-label text-label-md {{ $tag[1] }}">{{ $tag[0] }}</span>
            @endif
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-label text-label-md tabular-nums bg-surface-container-high text-on-surface border border-outline-variant" title="{{ $done }} dari {{ $total }} video selesai">
                {{ $done }}/{{ $total }}<span class="sr-only"> video selesai</span>
            </span>
        </div>
    </header>

    <div class="p-gutter-sm flex flex-col gap-gutter-sm">
        {{ $slot }}
    </div>
</section>
