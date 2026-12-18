@php
    // Kalimat singkat untuk tiap perubahan status.
    $describe = function ($log) {
        return match (true) {
            $log->from_status === null => 'menjadwalkan video',
            $log->to_status === \App\Enums\VideoStatus::Dikerjakan && $log->from_status === \App\Enums\VideoStatus::Revisi => 'mulai mengerjakan revisi',
            $log->to_status === \App\Enums\VideoStatus::Dikerjakan => 'mulai mengerjakan',
            $log->to_status === \App\Enums\VideoStatus::MenungguReview => 'mengirim hasil untuk direview',
            $log->to_status === \App\Enums\VideoStatus::Revisi => 'meminta revisi',
            $log->to_status === \App\Enums\VideoStatus::Selesai => 'meng-ACC',
            default => 'mengubah status ke "'.$log->to_status->label().'"',
        };
    };
    $bellLabel = $attentionCount > 0
        ? 'Notifikasi, '.$attentionCount.' video menunggu tindakan Anda'
        : 'Notifikasi, tidak ada video yang menunggu tindakan';
@endphp

{{-- Di HP, panel melebar mengikuti lebar header (wrap tidak "relative"); di layar sm ke atas panel menempel di bawah lonceng. --}}
<div class="sm:relative" id="notif-wrap">
    <div class="relative">
    <button id="notif-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="notif-panel" aria-label="{{ $bellLabel }}"
            class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-surface-container border border-outline-variant text-on-surface-variant transition-colors duration-state-change ease-state-change hover:text-on-surface hover:bg-surface-container-high focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue">
        <span class="material-symbols-outlined text-title-lg" aria-hidden="true">notifications</span>
    </button>
    @if ($attentionCount > 0)
        <span aria-hidden="true" class="badge-ping pointer-events-none absolute -top-1 -right-1 inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-error text-on-error font-label text-label-sm tabular-nums">{{ $attentionCount }}</span>
    @endif
    </div>

    <div id="notif-panel" hidden
         class="absolute inset-x-3 top-full mt-2 z-50 sm:inset-x-auto sm:right-0 sm:left-auto sm:mt-0 sm:top-12 sm:w-[22rem] rounded-lg bg-surface-container border border-outline-variant shadow-xl overflow-hidden">
        <div class="px-4 py-3 border-b border-outline-variant">
            <h2 class="font-title text-title-md text-on-surface">Notifikasi</h2>
        </div>

        @if ($attentionCount > 0)
            <a href="{{ $attentionUrl }}" class="flex items-center gap-3 px-4 py-3 bg-surface-container-high border-b border-outline-variant hover:bg-surface-container-low focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue">
                <span class="material-symbols-outlined text-warm-orange" aria-hidden="true">priority_high</span>
                <span class="font-body text-body-md text-on-surface">
                    @if (auth()->user()->isSvp())
                        <strong>{{ $attentionCount }}</strong> video menunggu review Anda
                    @else
                        <strong>{{ $attentionCount }}</strong> video perlu Anda kerjakan
                    @endif
                </span>
            </a>
        @endif

        @if ($notifications->isEmpty())
            <p class="px-4 py-8 text-center font-body text-body-md text-on-surface-variant">Belum ada aktivitas.</p>
        @else
            <ul class="max-h-[60vh] sm:max-h-96 overflow-y-auto overscroll-contain">
                @foreach ($notifications as $log)
                    <li class="border-t first:border-t-0 border-outline-variant">
                        <a href="{{ $log->video ? route('videos.show', $log->video) : '#' }}"
                           class="block px-4 py-3 hover:bg-surface-container-high focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue">
                            <p class="font-body text-body-md text-on-surface text-pretty break-words">
                                <span class="font-semibold">{{ $log->user?->name ?? 'Pengguna' }}</span>
                                {{ $describe($log) }}
                                @if ($log->video)
                                    <span class="text-on-primary-container">{{ $log->video->title }}</span>
                                @endif
                            </p>
                            @if ($log->note)
                                <p class="font-body text-body-sm text-on-surface-variant italic text-pretty">&ldquo;{{ \Illuminate\Support\Str::limit($log->note, 80) }}&rdquo;</p>
                            @endif
                            <p class="font-body text-body-sm text-on-surface-variant">{{ $log->created_at->diffForHumans() }}</p>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

<script>
    (function () {
        var btn = document.getElementById('notif-btn');
        var panel = document.getElementById('notif-panel');
        var wrap = document.getElementById('notif-wrap');

        function setOpen(open) {
            panel.hidden = !open;
            btn.setAttribute('aria-expanded', String(open));
        }
        btn.addEventListener('click', function () { setOpen(panel.hidden); });
        document.addEventListener('click', function (e) {
            if (!panel.hidden && !wrap.contains(e.target)) setOpen(false);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !panel.hidden) { setOpen(false); btn.focus(); }
        });
    })();
</script>
