@props([
    'variant' => 'primary',   // primary | secondary | danger | success | ghost
    'size' => 'md',           // md | sm
    'type' => 'button',
    'icon' => null,
    'href' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-full font-label text-label-lg transition-colors duration-state-change ease-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-electric-blue disabled:opacity-40 disabled:cursor-not-allowed';

    $sizes = [
        'md' => 'px-5 py-2.5',
        'sm' => 'px-3.5 py-1.5 !text-label-md',
    ];

    $variants = [
        'primary' => 'bg-primary text-on-primary hover:bg-electric-blue',
        'secondary' => 'bg-surface-container-high border border-outline text-on-surface hover:border-electric-blue',
        'danger' => 'bg-error text-on-error hover:opacity-90',
        'success' => 'bg-success text-on-success hover:opacity-90',
        'ghost' => 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high',
    ];

    $classes = $base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<span class="material-symbols-outlined text-title-lg" aria-hidden="true">{{ $icon }}</span>@endif
        <span>{{ $slot }}</span>
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<span class="material-symbols-outlined text-title-lg" aria-hidden="true">{{ $icon }}</span>@endif
        <span>{{ $slot }}</span>
    </button>
@endif
