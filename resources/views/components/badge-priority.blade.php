@props(['priority'])

<span class="inline-flex items-center px-3 py-1 rounded-full font-label text-label-md shrink-0 whitespace-nowrap {{ $priority->badgeClasses() }}">
    Prioritas: {{ $priority->label() }}
</span>
