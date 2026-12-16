@props(['icon' => 'inbox', 'title'])

<div {{ $attributes->merge(['class' => 'rounded-md bg-surface-container-low border border-outline-variant p-gutter-lg text-center flex flex-col items-center gap-2']) }}>
    <span class="material-symbols-outlined text-headline-lg text-on-surface-variant" aria-hidden="true">{{ $icon }}</span>
    <p class="font-title text-title-md text-on-surface">{{ $title }}</p>
    @if (trim((string) $slot) !== '')
        <p class="font-body text-body-sm text-on-surface-variant max-w-md text-pretty">{{ $slot }}</p>
    @endif
</div>
