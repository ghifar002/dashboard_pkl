@props(['subtitle' => null])

@php
    $hour = now()->hour;
    $word = $hour < 11 ? 'pagi' : ($hour < 15 ? 'siang' : ($hour < 18 ? 'sore' : 'malam'));
    $first = \Illuminate\Support\Str::before(auth()->user()->name, ' ');
@endphp

{{-- Sambutan di bagian atas dashboard, dengan latar gradasi dan ikon klaker yang melayang pelan. --}}
<section aria-label="Sambutan" class="hero-card relative overflow-hidden rounded-xl border border-outline-variant px-gutter-lg py-gutter-lg">
    <div class="relative z-10 flex flex-col gap-1.5 max-w-2xl">
        <h1 class="font-headline text-headline-lg sm:text-display-lg text-on-surface text-balance">
            Selamat {{ $word }}, {{ $first }}! <span class="wave" aria-hidden="true">👋</span>
        </h1>
        @if ($subtitle)
            <p class="font-body text-body-lg text-on-surface-variant text-pretty">{{ $subtitle }}</p>
        @endif
    </div>
    <span class="hero-icon float-slow material-symbols-outlined absolute right-6 top-1/2 -translate-y-1/2 text-[104px] opacity-70 hidden sm:block pointer-events-none select-none" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">movie</span>
</section>
