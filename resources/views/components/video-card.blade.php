@props([
    'video',
    'selectable' => false,   // checkbox untuk hapus massal (halaman Penjadwalan)
    'rank' => null,          // nomor urutan kerja (untuk Editor)
    'showDate' => true,      // false = tanggal sudah ada di judul kolom (papan per tanggal)
])

@php
    $chip = $video->deadlineChip();
    $priority = $video->priority;
    $status = $video->status;
    $done = $status === \App\Enums\VideoStatus::Selesai;
    $stage = $status->stage();
@endphp

{{-- Prioritas = pita warna di atas kartu (diredam kalau sudah selesai, karena tidak lagi mendesak).
     Status = lencana besar + bilah progres 3 tahap (dikerjakan, review, selesai). --}}
<article class="relative rounded-md bg-surface-container-high border border-outline-variant overflow-hidden flex flex-col card-hover">
    <div class="flex items-center gap-1.5 px-gutter-md py-1.5 font-label text-label-md uppercase tracking-wider {{ $done ? 'bg-surface-container-low text-on-surface-variant border-b border-outline-variant' : $priority->badgeClasses() }}">
        <span class="material-symbols-outlined text-[16px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">flag</span>
        <span>Prioritas {{ $priority->label() }}</span>
    </div>

    <div class="p-gutter-md flex flex-col justify-between gap-4 flex-1">
        <div class="flex flex-col gap-2.5">
            <div class="flex items-start gap-2.5">
                @if ($selectable)
                    <input type="checkbox" name="ids[]" value="{{ $video->id }}" form="bulk-form" hidden
                           aria-label="Pilih {{ $video->title }}"
                           class="bulk-cb relative z-10 mt-1 w-4 h-4 rounded border-outline bg-surface-container-low accent-primary shrink-0 cursor-pointer focus-visible:ring-2 focus-visible:ring-primary">
                @endif
                @if ($rank)
                    <span class="w-6 h-6 rounded-full bg-surface-container-low border border-outline-variant flex items-center justify-center font-mono text-mono-sm text-on-surface-variant shrink-0 tabular-nums" title="Urutan kerja disarankan">{{ $rank }}</span>
                @endif
                <h3 class="font-title text-title-lg text-on-surface min-w-0">
                    <a href="{{ route('videos.show', $video) }}" class="card-link break-words rounded after:absolute after:inset-0 focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue">{{ $video->title }}</a>
                </h3>
            </div>

            <p class="font-body text-body-md text-on-surface-variant line-clamp-2 text-pretty">{{ $video->brief }}</p>

            <div class="flex flex-col gap-2 pt-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full font-label text-label-lg shrink-0 whitespace-nowrap {{ $status->badgeClasses() }}">
                        <span class="material-symbols-outlined text-[18px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">{{ $status->icon() }}</span>
                        {{ $status->label() }}
                    </span>
                    @if ($chip)
                        <span class="inline-flex items-center px-3 py-1 rounded-full font-label text-label-md {{ $chip['classes'] }}">{{ $chip['text'] }}</span>
                    @endif
                </div>

                <div class="grid grid-cols-3 gap-1" role="img" aria-label="Progres pengerjaan: tahap {{ $stage }} dari 3">
                    @foreach (range(1, 3) as $step)
                        <span class="seg-grow h-1.5 rounded-full {{ $step <= $stage ? $status->progressClass() : 'bg-outline-variant' }}" style="--i: {{ $step }}"></span>
                    @endforeach
                </div>
            </div>
        </div>

        @if (isset($actions) && $actions->isNotEmpty())
            <div class="relative z-10">{{ $actions }}</div>
        @endif

        @if ($showDate || $video->drive_link)
            <div class="flex flex-wrap items-center {{ $showDate ? 'justify-between' : 'justify-end' }} gap-3 pt-3 border-t border-outline-variant">
                @if ($showDate)
                    <div class="flex items-center gap-2 text-on-surface-variant">
                        <span class="material-symbols-outlined text-title-md text-electric-blue" aria-hidden="true">event</span>
                        <span class="font-mono text-mono-sm tabular-nums"><span class="sr-only">Deadline: </span>{{ $video->deadlineLabel() }}</span>
                    </div>
                @endif
                @if ($video->drive_link)
                    <a href="{{ $video->drive_link }}" target="_blank" rel="noopener noreferrer"
                       class="relative z-10 inline-flex items-center gap-1.5 text-on-primary-container hover:underline font-label text-label-md rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue">
                        <span class="material-symbols-outlined text-title-md" aria-hidden="true">folder_open</span>
                        <span>Bahan Video</span>
                        <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
                        <span class="sr-only">(buka di tab baru)</span>
                    </a>
                @endif
            </div>
        @endif
    </div>
</article>
