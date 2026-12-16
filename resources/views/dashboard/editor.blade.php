@extends('layouts.app')

@section('title', 'Antrean Kerja')

@php
    $tabs = [
        'aktif' => 'Semua aktif',
        'revisi' => 'Revisi',
        'tinggi' => 'Prioritas tinggi',
        'mepet' => 'Mepet deadline',
    ];

    $emptyText = [
        'aktif' => 'Tidak ada video di antrean. Tugas baru dari SVP akan muncul di sini.',
        'revisi' => 'Tidak ada video yang perlu direvisi.',
        'tinggi' => 'Tidak ada video berprioritas tinggi saat ini.',
        'mepet' => 'Tidak ada video yang deadline-nya dalam 2 hari ke depan.',
    ];
@endphp

@section('content')
    <section aria-label="Judul halaman" class="flex flex-col gap-1">
        <h1 class="font-headline text-headline-lg text-on-surface text-balance">Antrean Kerja</h1>
        <p class="font-body text-body-lg text-on-surface-variant text-pretty">
            Video yang perlu Anda kerjakan, per tanggal deadline. Mulai dari kolom paling kiri.
        </p>
    </section>

    <section aria-label="Ringkasan" class="grid grid-cols-1 sm:grid-cols-3 gap-gutter-md">
        <x-stat-card label="Antrean aktif" :value="$counts['aktif']" icon="video_library" tone="default" :href="route('dashboard', ['filter' => 'aktif'])" />
        <x-stat-card label="Perlu revisi" :value="$counts['revisi']" icon="replay" tone="warning" :href="route('dashboard', ['filter' => 'revisi'])" />
        <x-stat-card label="Mepet deadline" :value="$counts['mepet']" icon="alarm" :tone="$counts['mepet'] > 0 ? 'danger' : 'default'" hint="Terlambat atau ≤ 2 hari" :href="route('dashboard', ['filter' => 'mepet'])" />
    </section>

    <div id="editor-region" class="flex flex-col gap-gutter-md transition-opacity duration-state-change ease-state-change">
        <nav aria-label="Filter antrean" class="flex flex-wrap gap-2">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('dashboard', ['filter' => $key]) }}" data-swap="editor-region"
                   @if ($filter === $key) aria-current="page" @endif
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full font-label text-label-md transition-colors duration-state-change ease-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue {{ $filter === $key ? 'bg-primary text-on-primary' : 'bg-surface-container-high border border-outline-variant text-on-surface-variant hover:text-on-surface' }}">
                    {{ $label }}
                    <span class="tabular-nums opacity-80">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>

        @if ($videos->isEmpty())
            <article class="rounded-lg bg-surface-container border border-outline-variant p-gutter-lg">
                <x-empty-state icon="inbox" :title="$tabs[$filter].': kosong'">{{ $emptyText[$filter] }}</x-empty-state>
            </article>
        @else
            <x-date-board id="queue-board" :count="$groups->count()">
                @foreach ($groups as $date => $items)
                    @php $row = $totals->get($date); @endphp
                    <x-date-column :date="$date"
                                   :done="(int) ($row->done ?? 0)"
                                   :total="(int) ($row->total ?? $items->count())">
                        @foreach ($items as $video)
                            @php
                                $isNew = $video->status === \App\Enums\VideoStatus::Baru;
                                $isRevision = $video->status === \App\Enums\VideoStatus::Revisi;
                                $revisionLog = $isRevision ? $video->logs->last(fn ($l) => $l->to_status === \App\Enums\VideoStatus::Revisi) : null;
                                $failed = (int) old('_work_id') === $video->id;
                            @endphp

                            <x-video-card :video="$video" :show-date="false">
                                <x-slot:actions>
                                    <div class="flex flex-col gap-2.5">
                                        @if ($revisionLog?->note)
                                            <div role="note" class="rounded-md bg-warning-container text-on-warning-container px-3 py-2">
                                                <p class="font-label text-label-md">Catatan revisi dari {{ $revisionLog->user?->name ?? 'SVP' }}</p>
                                                <p class="font-body text-body-md whitespace-pre-line break-words">{{ $revisionLog->note }}</p>
                                            </div>
                                        @endif

                                        @if ($isNew)
                                            <form method="POST" action="{{ route('videos.start', $video) }}">
                                                @csrf
                                                <input type="hidden" name="from" value="queue">
                                                <x-button type="submit" size="sm" icon="play_arrow" class="w-full">Mulai Kerjakan</x-button>
                                            </form>
                                        @else
                                            <details class="group/send" @if ($failed) open @endif>
                                                <summary class="cursor-pointer select-none list-none [&::-webkit-details-marker]:hidden inline-flex items-center gap-1.5 w-full justify-center px-3.5 py-1.5 rounded-full bg-primary text-on-primary font-label text-label-md hover:bg-electric-blue focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-electric-blue">
                                                    <span class="material-symbols-outlined text-title-lg" aria-hidden="true">send</span>
                                                    <span>Kirim hasil edit</span>
                                                    <span class="material-symbols-outlined text-title-lg transition-transform group-open/send:rotate-180" aria-hidden="true">expand_more</span>
                                                </summary>

                                                <form method="POST" action="{{ route('videos.submit', $video) }}" class="flex flex-col gap-2.5 pt-3">
                                                    @csrf
                                                    <input type="hidden" name="from" value="queue">
                                                    <input type="hidden" name="_work_id" value="{{ $video->id }}">

                                                    <div class="flex flex-col gap-1.5">
                                                        <label for="result-{{ $video->id }}" class="font-label text-label-lg text-on-surface">Link hasil edit</label>
                                                        <input id="result-{{ $video->id }}" type="url" name="result_link" required maxlength="500" inputmode="url"
                                                               placeholder="https://..." value="{{ $failed ? old('result_link') : '' }}"
                                                               @if ($failed && $errors->has('result_link')) aria-invalid="true" aria-describedby="result-{{ $video->id }}-error" @endif
                                                               class="w-full px-3.5 py-2.5 rounded-md bg-surface-container-low border {{ $failed && $errors->has('result_link') ? 'border-error' : 'border-outline' }} text-body-md text-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus:border-electric-blue">
                                                        @if ($failed && $errors->has('result_link'))
                                                            <p id="result-{{ $video->id }}-error" class="font-body text-body-sm text-error">{{ $errors->first('result_link') }}</p>
                                                        @endif
                                                    </div>

                                                    <div class="flex flex-col gap-1.5">
                                                        <label for="note-{{ $video->id }}" class="font-label text-label-lg text-on-surface">Catatan <span class="font-normal text-on-surface-variant">(opsional)</span></label>
                                                        <textarea id="note-{{ $video->id }}" name="note" rows="2" maxlength="2000"
                                                                  class="w-full px-3.5 py-2.5 rounded-md bg-surface-container-low border border-outline text-body-md text-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus:border-electric-blue">{{ $failed ? old('note') : '' }}</textarea>
                                                    </div>

                                                    <x-button type="submit" size="sm" icon="send" class="w-full">Kirim untuk Review</x-button>
                                                </form>
                                            </details>
                                        @endif
                                    </div>
                                </x-slot:actions>
                            </x-video-card>
                        @endforeach
                    </x-date-column>
                @endforeach
            </x-date-board>
        @endif
    </div>
@endsection
