@extends('layouts.app')

@section('title', $video->title)

@php
    $V = \App\Enums\VideoStatus::class;
    $isSvp = auth()->user()->isSvp();
    $status = $video->status;

    $canStart = in_array($status, [$V::Baru, $V::Revisi], true);
    $canSubmit = in_array($status, [$V::Baru, $V::Dikerjakan, $V::Revisi], true);
    $inReview = $status === $V::MenungguReview;
    $isDone = $status === $V::Selesai;
    $chip = $video->deadlineChip();

    $backUrl = $isSvp ? route('videos.index') : route('dashboard');
    $backLabel = $isSvp ? 'Kembali ke Penjadwalan' : 'Kembali ke Antrean Kerja';

    $card = 'rounded-lg bg-surface-container border border-outline-variant p-gutter-lg flex flex-col gap-gutter-md';
@endphp

@section('content')
    <section aria-label="Judul halaman" class="flex flex-col gap-3">
        <a href="{{ $backUrl }}" class="inline-flex items-center gap-1 w-fit font-label text-label-md text-on-surface-variant hover:text-on-surface focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue rounded">
            <span class="material-symbols-outlined text-title-lg" aria-hidden="true">arrow_back</span>{{ $backLabel }}
        </a>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <h1 class="font-headline text-headline-lg text-on-surface text-balance min-w-0 break-words">{{ $video->title }}</h1>
            <div class="flex flex-wrap items-center gap-2">
                <x-badge-priority :priority="$video->priority" />
                <x-badge-status :status="$video->status" />
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter-lg">
        <div class="lg:col-span-2 flex flex-col gap-gutter-lg">

            {{-- Detail --}}
            <article class="{{ $card }}">
                <header class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-electric-blue text-headline-md" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">play_circle</span>
                    <h2 class="font-headline text-headline-md text-on-surface">Detail Video</h2>
                </header>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
                    <div class="flex flex-col gap-1">
                        <dt class="font-label text-label-md text-on-surface-variant">Deadline</dt>
                        <dd class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-mono-sm tabular-nums text-on-surface">{{ $video->deadlineLabel() }}</span>
                            @if ($chip)
                                <span class="inline-flex items-center px-3 py-1 rounded-full font-label text-label-md {{ $chip['classes'] }}">{{ $chip['text'] }}</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="font-label text-label-md text-on-surface-variant">Editor</dt>
                        <dd class="font-body text-body-md text-on-surface">{{ $video->editor?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="font-label text-label-md text-on-surface-variant">Dijadwalkan oleh</dt>
                        <dd class="font-body text-body-md text-on-surface">{{ $video->creator?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="font-label text-label-md text-on-surface-variant">Jumlah revisi</dt>
                        <dd class="font-body text-body-md text-on-surface tabular-nums">{{ $video->revision_count }}</dd>
                    </div>
                </dl>

                <div class="flex flex-col gap-1">
                    <h3 class="font-label text-label-md text-on-surface-variant">Briefing</h3>
                    <p class="font-body text-body-lg text-on-surface whitespace-pre-line break-words">{{ $video->brief }}</p>
                </div>

                {{-- Bahan mentah (bila dikirim online) hanya untuk Editor; SVP cukup melihat hasil edit. --}}
                @if (($video->drive_link && ! $isSvp) || $video->result_link)
                    <div class="flex flex-wrap gap-3 pt-2 border-t border-outline-variant">
                        @if ($video->drive_link && ! $isSvp)
                            <x-button variant="secondary" icon="folder_open" :href="$video->drive_link" target="_blank" rel="noopener noreferrer">Buka bahan mentah</x-button>
                        @endif
                        @if ($video->result_link)
                            <x-button icon="movie" :href="$video->result_link" target="_blank" rel="noopener noreferrer">Buka hasil edit</x-button>
                        @endif
                    </div>
                @endif
            </article>

            {{-- Catatan revisi terakhir (disorot agar Editor tidak terlewat) --}}
            @if ($latestRevision)
                <div role="note" class="rounded-lg bg-warning-container text-on-warning-container p-gutter-md flex gap-3">
                    <span class="material-symbols-outlined text-headline-md shrink-0" aria-hidden="true">replay</span>
                    <div class="min-w-0">
                        <h2 class="font-title text-title-md">Catatan revisi dari {{ $latestRevision->user?->name ?? 'SVP' }}</h2>
                        <p class="font-body text-body-md whitespace-pre-line break-words mt-1">{{ $latestRevision->note }}</p>
                    </div>
                </div>
            @endif

            {{-- Aksi Editor --}}
            @can('work', $video)
                <article class="{{ $card }}">
                    <header class="flex items-center gap-2.5">
                        <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">edit</span>
                        <h2 class="font-headline text-headline-md text-on-surface">Pengerjaan</h2>
                    </header>

                    @if ($canStart)
                        <form method="POST" action="{{ route('videos.start', $video) }}" class="flex flex-col gap-gutter-md">
                            @csrf
                            <x-textarea id="start_note" name="note" label="Catatan (opsional)" rows="2" :old="false"
                                        placeholder="Mis. mulai dikerjakan hari ini, perkiraan selesai besok." />
                            <div class="flex justify-end">
                                <x-button type="submit" variant="secondary" icon="play_arrow">Mulai Kerjakan</x-button>
                            </div>
                        </form>
                    @endif

                    @if ($canSubmit)
                        @if ($canStart)<div class="border-t border-outline-variant"></div>@endif
                        <form method="POST" action="{{ route('videos.submit', $video) }}" class="flex flex-col gap-gutter-md">
                            @csrf
                            <x-input id="submit_result_link" name="result_link" type="url" label="Link hasil edit" required
                                     :value="$video->result_link"
                                     placeholder="https://..."
                                     hint="Pastikan akses link sudah dibagikan ke SVP." />
                            <x-textarea id="submit_note" name="note" label="Catatan untuk SVP (opsional)" rows="2"
                                        placeholder="Mis. versi 1, durasi 58 detik, musik latar sudah diganti." />
                            <div class="flex justify-end">
                                <x-button type="submit" icon="send">Kirim untuk Review</x-button>
                            </div>
                        </form>
                    @endif

                    @if ($inReview)
                        <p class="font-body text-body-md text-on-surface-variant">Hasil edit sudah dikirim dan sedang menunggu review SVP. Anda akan melihat status di sini begitu ada keputusan.</p>
                    @endif

                    @if ($isDone)
                        <p class="font-body text-body-md text-on-surface-variant">Video ini sudah di-ACC. Terima kasih!</p>
                    @endif
                </article>
            @endcan

            {{-- Aksi SVP: review --}}
            @if ($isSvp)
                <article class="{{ $card }}">
                    <header class="flex items-center gap-2.5">
                        <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">rate_review</span>
                        <h2 class="font-headline text-headline-md text-on-surface">Review</h2>
                    </header>

                    @if ($inReview)
                        <p class="font-body text-body-md text-on-surface-variant">
                            Tonton hasil edit lewat tombol "Buka hasil edit", lalu putuskan: minta revisi atau ACC.
                        </p>
                        <form method="POST" action="{{ route('videos.review', $video) }}" class="flex flex-col gap-gutter-md">
                            @csrf
                            <x-textarea id="review_note" name="note" label="Catatan" rows="3"
                                        hint="Wajib diisi jika meminta revisi. Untuk ACC, catatan boleh dikosongkan."
                                        placeholder="Mis. tolong naikkan volume musik dan perpendek intro." />
                            <div class="flex flex-wrap justify-end gap-3">
                                <x-button type="submit" name="action" value="revisi" variant="secondary" icon="replay">Minta Revisi</x-button>
                                <x-button type="submit" name="action" value="acc" variant="success" icon="check_circle">ACC</x-button>
                            </div>
                        </form>
                    @elseif ($isDone)
                        <p class="font-body text-body-md text-on-surface-variant">Video ini sudah di-ACC{{ $video->completed_at ? ' pada '.$video->completed_at->translatedFormat('d M Y, H:i') : '' }}.</p>
                    @else
                        <p class="font-body text-body-md text-on-surface-variant">Video masih di tangan editor. Tombol review muncul setelah editor mengirim hasil edit.</p>
                    @endif
                </article>

                {{-- Ubah jadwal / hapus --}}
                <article class="{{ $card }}">
                    <details @if ($errors->hasAny(['title', 'brief', 'drive_link', 'priority', 'deadline'])) open @endif>
                        <summary class="cursor-pointer select-none flex items-center gap-2.5 font-headline text-headline-md text-on-surface focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue rounded">
                            <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">tune</span>
                            Ubah jadwal atau hapus
                        </summary>

                        <div class="flex flex-col gap-gutter-lg pt-gutter-md">
                            @if ($isDone)
                                <p class="font-body text-body-md text-on-surface-variant">Video yang sudah selesai tidak bisa diubah.</p>
                            @else
                                <form method="POST" action="{{ route('videos.update', $video) }}" class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
                                    @csrf
                                    @method('PUT')

                                    <x-input name="title" label="Judul Video" required :value="$video->title" maxlength="150" />
                                    <x-input name="deadline" type="date" label="Tanggal Deadline" required :value="$video->deadline->toDateString()" />
                                    <x-select name="priority" label="Status Video — Prioritas" required :options="\App\Enums\Priority::options()" :value="$video->priority->value" />
                                    <x-input name="drive_link" type="url" label="Link Bahan Mentah (opsional)" :value="$video->drive_link" class="md:col-span-2" placeholder="https://..." />
                                    <x-textarea name="brief" label="Briefing" required rows="3" :value="$video->brief" class="md:col-span-2" />

                                    <div class="md:col-span-2 flex justify-end">
                                        <x-button type="submit" icon="save">Simpan Perubahan</x-button>
                                    </div>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('videos.destroy', $video) }}"
                                  onsubmit="return confirm('Hapus video ini? Riwayat dan catatannya ikut terhapus dan tidak bisa dikembalikan.')"
                                  class="flex justify-start pt-gutter-md border-t border-outline-variant">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="danger" icon="delete">Hapus Jadwal</x-button>
                            </form>
                        </div>
                    </details>
                </article>
            @endif
        </div>

        {{-- Riwayat --}}
        <aside aria-label="Riwayat status" class="{{ $card }} self-start">
            <header class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">history</span>
                <h2 class="font-headline text-headline-md text-on-surface">Riwayat &amp; Catatan</h2>
            </header>

            <ol class="flex flex-col gap-gutter-md">
                @foreach ($video->logs->reverse() as $log)
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-8 h-8 rounded-full flex items-center justify-center shrink-0 {{ $log->to_status->badgeClasses() }}">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">{{ $log->to_status->icon() }}</span>
                        </span>
                        <div class="min-w-0">
                            <p class="font-title text-title-md text-on-surface">{{ $log->from_status === null ? 'Dijadwalkan' : $log->to_status->label() }}</p>
                            <p class="font-body text-body-sm text-on-surface-variant">
                                {{ $log->user?->name ?? 'Pengguna dihapus' }} · {{ $log->created_at->translatedFormat('d M Y, H:i') }}
                            </p>
                            @if ($log->note)
                                <p class="mt-1.5 rounded-md bg-surface-container-low border border-outline-variant px-3 py-2 font-body text-body-sm text-on-surface whitespace-pre-line break-words">{{ $log->note }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </aside>
    </div>
@endsection
