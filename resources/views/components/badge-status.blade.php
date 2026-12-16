@props(['status'])

<span class="inline-flex items-center gap-1 px-3 py-1 rounded-full font-label text-label-md shrink-0 whitespace-nowrap {{ $status->badgeClasses() }}">
    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">{{ $status->icon() }}</span>
    {{ $status->label() }}
</span>
