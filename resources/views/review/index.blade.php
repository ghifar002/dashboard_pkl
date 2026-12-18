@extends('layouts.app')

@section('title', 'Review')

@php
    $tabs = ['menunggu' => 'Menunggu review', 'selesai' => 'Sudah di-ACC'];
@endphp

@section('content')
    <section aria-label="Judul halaman" class="flex flex-col gap-1">
        <h1 class="font-headline text-headline-lg text-on-surface text-balance">Review</h1>
        <p class="font-body text-body-lg text-on-surface-variant text-pretty">
            Hasil edit per tanggal deadline. Yang menunggu keputusan bisa langsung di-ACC atau diminta revisi dari kartunya; yang sudah di-ACC bisa dilihat kembali di tab kedua.
        </p>
    </section>

    <div id="review-region" class="flex flex-col gap-gutter-md transition-opacity duration-state-change ease-state-change">
        <nav aria-label="Tampilan review" class="flex flex-wrap gap-2">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('review.index', $key === 'menunggu' ? [] : ['filter' => $key]) }}" data-swap="review-region"
                   @if ($filter === $key) aria-current="page" @endif
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full font-label text-label-md transition-colors duration-state-change ease-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue {{ $filter === $key ? 'bg-primary text-on-primary' : 'bg-surface-container-high border border-outline-variant text-on-surface-variant hover:text-on-surface' }}">
                    {{ $label }}
                    <span class="tabular-nums opacity-80">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>

        @if ($videos->isEmpty())
            <article class="rounded-lg bg-surface-container border border-outline-variant p-gutter-lg">
                @if ($filter === 'selesai')
                    <x-empty-state icon="inventory_2" title="Belum ada video yang di-ACC">
                        Video yang Anda ACC akan tersimpan di sini.
                    </x-empty-state>
                @else
                    <x-empty-state icon="done_all" title="Tidak ada yang menunggu review">
                        Hasil edit yang dikirim editor akan muncul di sini.
                    </x-empty-state>
                @endif
            </article>
        @elseif ($filter === 'selesai')
            <p role="status" class="font-label text-label-lg text-on-surface tabular-nums">{{ $counts['selesai'] }} video sudah di-ACC @if ($counts['selesai'] > $videos->count()) (menampilkan {{ $videos->count() }} terbaru) @endif</p>

            <x-date-board id="review-done-board" :count="$groups->count()">
                @foreach ($groups as $date => $items)
                    @php $row = $totals->get($date); @endphp
                    <x-date-column :date="$date"
                                   :done="(int) ($row->done ?? 0)"
                                   :total="(int) ($row->total ?? $items->count())">
                        @foreach ($items as $video)
                            <x-video-card :video="$video" :show-date="false" />
                        @endforeach
                    </x-date-column>
                @endforeach
            </x-date-board>
        @else
            <p role="status" class="font-label text-label-lg text-on-surface tabular-nums">{{ $videos->count() }} video menunggu review</p>

            <x-date-board id="review-board" :count="$groups->count()">
                @foreach ($groups as $date => $items)
                    @php $row = $totals->get($date); @endphp
                    <x-date-column :date="$date"
                                   :done="(int) ($row->done ?? 0)"
                                   :total="(int) ($row->total ?? $items->count())">
                        @foreach ($items as $video)
                            @php
                                $chip = $video->deadlineChip();
                                $submission = $video->logs->last(fn ($l) => $l->to_status === \App\Enums\VideoStatus::MenungguReview);
                                $failedHere = (int) old('_review_id') === $video->id;
                            @endphp

                            <article class="rounded-md bg-surface-container-high border border-outline-variant overflow-hidden">
                                {{-- Kartu bisa dilipat dan tertutup secara bawaan agar ringkas; terbuka otomatis kalau ada galat validasi. --}}
                                <details class="group/card" @if ($failedHere) open @endif>
                                    <summary class="block cursor-pointer select-none list-none [&::-webkit-details-marker]:hidden focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-electric-blue">
                                        <div class="flex items-center gap-1.5 px-gutter-md py-1.5 font-label text-label-md uppercase tracking-wider {{ $video->priority->badgeClasses() }}">
                                            <span class="material-symbols-outlined text-[16px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">flag</span>
                                            <span>Prioritas {{ $video->priority->label() }}</span>
                                            <span class="ml-auto inline-flex items-center gap-1 normal-case tracking-normal">
                                                <span class="group-open/card:hidden">Buka</span>
                                                <span class="hidden group-open/card:inline">Tutup</span>
                                                <span class="material-symbols-outlined text-[20px] transition-transform group-open/card:rotate-180" aria-hidden="true">expand_more</span>
                                            </span>
                                        </div>

                                        <div class="px-gutter-md pt-gutter-md pb-3 flex flex-col gap-1.5">
                                            <h4 class="font-title text-title-lg text-on-surface break-words">{{ $video->title }}</h4>
                                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 font-body text-body-sm text-on-surface-variant">
                                                <span class="inline-flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">schedule</span>
                                                    Dikirim {{ $video->submitted_at?->diffForHumans() ?? '—' }}
                                                </span>
                                                @if ($video->revision_count > 0)
                                                    <span class="inline-flex items-center gap-1">
                                                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">replay</span>
                                                        {{ $video->revision_count }}x revisi
                                                    </span>
                                                @endif
                                                @if ($chip)
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-label text-label-md {{ $chip['classes'] }}">{{ $chip['text'] }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </summary>

                                    <div class="px-gutter-md pb-gutter-md flex flex-col gap-3 cursor-pointer" data-href="{{ route('videos.show', $video) }}">
                                <a href="{{ route('videos.show', $video) }}" class="sr-only focus:not-sr-only focus:self-start font-label text-label-lg text-on-primary-container underline">Buka halaman detail</a>
                                    @if ($submission?->note)
                                        <div role="note" class="rounded-md bg-surface-container-low border border-outline-variant px-3 py-2">
                                            <p class="font-label text-label-md text-on-surface-variant">Catatan dari {{ $submission->user?->name ?? 'Editor' }}</p>
                                            <p class="font-body text-body-md text-on-surface whitespace-pre-line break-words">{{ $submission->note }}</p>
                                        </div>
                                    @endif

                                    <details class="group">
                                        <summary class="cursor-pointer select-none inline-flex items-center gap-1 font-label text-label-lg text-on-primary-container rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue">
                                            <span class="material-symbols-outlined text-title-lg transition-transform group-open:rotate-90" aria-hidden="true">chevron_right</span>
                                            Lihat briefing
                                        </summary>
                                        <p class="font-body text-body-md text-on-surface whitespace-pre-line break-words pt-2 pl-6">{{ $video->brief }}</p>
                                    </details>

                                    <div class="flex flex-wrap gap-2">
                                        @if ($video->result_link)
                                            <x-button size="sm" icon="movie" :href="$video->result_link" target="_blank" rel="noopener noreferrer">Buka hasil edit</x-button>
                                        @endif
                                    </div>

                                    <form method="POST" action="{{ route('videos.review', $video) }}" class="review-form flex flex-col gap-3 pt-3 border-t border-outline-variant">
                                        @csrf
                                        <input type="hidden" name="from" value="review">
                                        <input type="hidden" name="_review_id" value="{{ $video->id }}">

                                        <div class="flex flex-col gap-1.5">
                                            <label for="note-{{ $video->id }}" class="font-label text-label-lg text-on-surface">Catatan</label>
                                            <textarea id="note-{{ $video->id }}" name="note" rows="2" maxlength="2000"
                                                      placeholder="Wajib diisi jika minta revisi."
                                                      @if ($failedHere) aria-invalid="true" aria-describedby="note-{{ $video->id }}-error" @endif
                                                      class="w-full px-3.5 py-2.5 rounded-md bg-surface-container-low border {{ $failedHere ? 'border-error' : 'border-outline' }} text-body-md text-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus:border-electric-blue">{{ $failedHere ? old('note') : '' }}</textarea>
                                            @if ($failedHere && $errors->has('note'))
                                                <p id="note-{{ $video->id }}-error" class="font-body text-body-sm text-error">{{ $errors->first('note') }}</p>
                                            @endif
                                        </div>

                                        <div class="grid grid-cols-2 gap-2">
                                            <x-button type="submit" name="action" value="revisi" variant="secondary" icon="replay">Revisi</x-button>
                                            <x-button type="submit" name="action" value="acc" variant="success" icon="check_circle" data-confirm="ACC video &quot;{{ $video->title }}&quot; dan tandai selesai? Ini tidak bisa dibatalkan.">ACC</x-button>
                                        </div>
                                    </form>
                                    </div>
                                </details>
                            </article>
                        @endforeach
                    </x-date-column>
                @endforeach
            </x-date-board>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        // Kartu yang sudah dibuka: klik area kosongnya untuk pindah ke halaman detail.
        document.addEventListener('click', function (e) {
            var zone = e.target.closest('[data-href]');
            if (!zone) return;
            if (e.target.closest('a, button, input, textarea, select, label, form, summary, details details')) return;
            if (window.getSelection && String(window.getSelection())) return; // sedang memilih teks
            window.goWithPulse(zone.closest('article'), zone.getAttribute('data-href'));
        });

        // Delegasi: form review dibuat ulang saat tab berganti, jadi pasang di dokumen.
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.review-form button[name="action"]');
            if (!btn) return;
            var note = btn.form.querySelector('textarea[name="note"]');
            // Catatan wajib hanya saat minta revisi.
            note.required = btn.value === 'revisi';
            var msg = btn.getAttribute('data-confirm');
            if (msg && !window.confirm(msg)) e.preventDefault();
        });
    })();
</script>
@endpush
