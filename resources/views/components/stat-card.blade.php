@props([
    'label',
    'value',
    'icon',
    'tone' => 'default',   // default | info | warning | danger | success
    'hint' => null,
    'href' => null,
])

@php
    $tones = [
        'default' => 'bg-primary-container text-on-primary-container',
        'info' => 'bg-secondary-container text-on-secondary-container',
        'warning' => 'bg-warning-container text-on-warning-container',
        'danger' => 'bg-error text-on-error',
        'success' => 'bg-success-container text-on-success-container',
    ];
@endphp

<div class="relative rounded-lg bg-surface-container border border-outline-variant p-gutter-md flex items-start gap-3 {{ $href ? 'hover:border-electric-blue transition-colors duration-state-change ease-state-change' : '' }}">
    <span class="w-10 h-10 rounded-md flex items-center justify-center shrink-0 {{ $tones[$tone] ?? $tones['default'] }}">
        <span class="material-symbols-outlined text-title-lg" aria-hidden="true">{{ $icon }}</span>
    </span>
    <div class="min-w-0">
        <p class="font-headline text-headline-lg text-on-surface tabular-nums">{{ $value }}</p>
        @if ($href)
            <a href="{{ $href }}" class="font-label text-label-md text-on-surface-variant after:absolute after:inset-0 after:rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue">{{ $label }}</a>
        @else
            <p class="font-label text-label-md text-on-surface-variant">{{ $label }}</p>
        @endif
        @if ($hint)
            <p class="font-body text-body-sm text-on-surface-variant mt-0.5">{{ $hint }}</p>
        @endif
    </div>
</div>
