@props([
    'video',
    'showStatus' => true,
    'meta' => null,
])

@php $chip = $video->deadlineChip(); @endphp

<li class="flex flex-wrap items-center justify-between gap-3 py-3 border-t first:border-t-0 border-outline-variant">
    <div class="min-w-0">
        <a href="{{ route('videos.show', $video) }}" class="font-title text-title-md text-on-surface hover:underline break-words focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue rounded">{{ $video->title }}</a>
        <p class="font-body text-body-sm text-on-surface-variant">
            {{ $video->editor?->name ?? 'Belum ada editor' }} · Deadline {{ $video->deadlineLabel() }}@if ($meta) · {{ $meta }}@endif
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @if ($chip)
            <span class="inline-flex items-center px-3 py-1 rounded-full font-label text-label-md {{ $chip['classes'] }}">{{ $chip['text'] }}</span>
        @endif
        <x-badge-priority :priority="$video->priority" />
        @if ($showStatus)
            <x-badge-status :status="$video->status" />
        @endif
        {{ $slot }}
    </div>
</li>
