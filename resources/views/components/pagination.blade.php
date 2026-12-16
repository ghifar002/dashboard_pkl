@props(['paginator', 'noun' => 'video'])

@if ($paginator->total() > 0)
    <footer class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-outline-variant">
        <span class="font-body text-body-sm text-on-surface-variant tabular-nums">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} {{ $noun }}
        </span>

        @if ($paginator->hasPages())
            @php
                $current = $paginator->currentPage();
                $last = $paginator->lastPage();
                $circle = 'w-9 h-9 rounded-full flex items-center justify-center font-label text-label-md tabular-nums transition-colors duration-state-change ease-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue';
            @endphp
            <nav aria-label="Paginasi" class="flex items-center gap-1.5">
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" class="{{ $circle }} bg-surface-container-high border border-outline-variant text-on-surface-variant opacity-50 cursor-not-allowed">
                        <span class="material-symbols-outlined text-title-lg" aria-hidden="true">chevron_left</span>
                        <span class="sr-only">Halaman sebelumnya</span>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $circle }} bg-surface-container-high border border-outline-variant text-on-surface-variant hover:text-on-surface">
                        <span class="material-symbols-outlined text-title-lg" aria-hidden="true">chevron_left</span>
                        <span class="sr-only">Halaman sebelumnya</span>
                    </a>
                @endif

                @foreach ($paginator->getUrlRange(max(1, $current - 2), min($last, $current + 2)) as $page => $url)
                    @if ($page === $current)
                        <span aria-current="page" class="{{ $circle }} bg-primary text-on-primary">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="{{ $circle }} bg-surface-container-high border border-outline-variant text-on-surface-variant hover:text-on-surface" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $circle }} bg-surface-container-high border border-outline-variant text-on-surface-variant hover:text-on-surface">
                        <span class="material-symbols-outlined text-title-lg" aria-hidden="true">chevron_right</span>
                        <span class="sr-only">Halaman berikutnya</span>
                    </a>
                @else
                    <span aria-disabled="true" class="{{ $circle }} bg-surface-container-high border border-outline-variant text-on-surface-variant opacity-50 cursor-not-allowed">
                        <span class="material-symbols-outlined text-title-lg" aria-hidden="true">chevron_right</span>
                        <span class="sr-only">Halaman berikutnya</span>
                    </span>
                @endif
            </nav>
        @endif
    </footer>
@endif
