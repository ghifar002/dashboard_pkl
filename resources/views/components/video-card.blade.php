@props([
    'video',
    'selectable' => false,   // checkbox untuk hapus massal (halaman Penjadwalan)
    'showEditor' => false,   // tampilkan nama editor (untuk SVP)
    'showCreator' => false,  // tampilkan pengirim tugas (untuk Editor)
    'rank' => null,          // nomor urutan kerja (untuk Editor)
])

@php $chip = $video->deadlineChip(); @endphp

<article class="relative rounded-md bg-surface-container-high border border-outline-variant p-gutter-md flex flex-col justify-between gap-3 hover:border-electric-blue transition-colors duration-state-change ease-state-change">
    <div class="flex flex-col gap-2">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                @if ($selectable)
                    <input type="checkbox" name="ids[]" value="{{ $video->id }}" form="bulk-form" hidden
                           aria-label="Pilih {{ $video->title }}"
                           class="bulk-cb relative z-10 w-4 h-4 rounded border-outline bg-surface-container-low accent-primary shrink-0 cursor-pointer focus-visible:ring-2 focus-visible:ring-primary">
                @endif
                @if ($rank)
                    <span class="w-6 h-6 rounded-full bg-surface-container-low border border-outline-variant flex items-center justify-center font-mono text-mono-sm text-on-surface-variant shrink-0 tabular-nums" title="Urutan kerja disarankan">{{ $rank }}</span>
                @endif
                <span class="material-symbols-outlined text-electric-blue text-title-lg shrink-0" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">play_circle</span>
                <h3 class="font-title text-title-lg text-on-surface min-w-0">
                    <a href="{{ route('videos.show', $video) }}" class="card-link break-words rounded after:absolute after:inset-0 focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue">{{ $video->title }}</a>
                </h3>
            </div>
            <x-badge-priority :priority="$video->priority" />
        </div>

        <p class="font-body text-body-md text-on-surface-variant line-clamp-2 text-pretty">{{ $video->brief }}</p>

        <div class="flex flex-wrap items-center gap-2">
            <x-badge-status :status="$video->status" />
            @if ($chip)
                <span class="inline-flex items-center px-3 py-1 rounded-full font-label text-label-md {{ $chip['classes'] }}">{{ $chip['text'] }}</span>
            @endif
            @if ($showEditor && $video->editor)
                <span class="inline-flex items-center gap-1 font-body text-body-sm text-on-surface-variant">
                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">person</span>{{ $video->editor->name }}
                </span>
            @endif
            @if ($showCreator && $video->creator)
                <span class="inline-flex items-center gap-1 font-body text-body-sm text-on-surface-variant">
                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">outbox</span>Dari {{ $video->creator->name }}
                </span>
            @endif
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-outline-variant">
        <div class="flex items-center gap-2 text-on-surface-variant">
            <span class="material-symbols-outlined text-title-md text-electric-blue" aria-hidden="true">event</span>
            <span class="font-mono text-mono-sm tabular-nums">Deadline: {{ $video->deadlineLabel() }}</span>
        </div>
        <a href="{{ $video->drive_link }}" target="_blank" rel="noopener noreferrer"
           class="relative z-10 inline-flex items-center gap-1.5 text-on-primary-container hover:underline font-label text-label-md rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">folder_open</span>
            <span>Bahan Video (Google Drive)</span>
            <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            <span class="sr-only">(buka di tab baru)</span>
        </a>
    </div>
</article>
