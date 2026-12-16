@props([
    'name',
    'label',
    'id' => null,
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'required' => false,
    'placeholder' => null,
    'old' => true,   // false = jangan isi ulang dari input sebelumnya (dipakai bila ada dua form dengan nama field sama)
])

@php
    $id = $id ?? $name;
    $current = $type === 'password' ? '' : ($old ? old($name, $value) : $value);
    $error = $errors->first($name);
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'flex flex-col gap-1.5']) }}>
    <label for="{{ $id }}" class="font-label text-label-lg text-on-surface">
        {{ $label }}@if ($required)<span class="text-error" aria-hidden="true"> *</span>@endif
    </label>

    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $current }}"
           @if ($placeholder) placeholder="{{ $placeholder }}" @endif
           @required($required)
           @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
           {{ $attributes->except('class') }}
           class="w-full px-3.5 py-2.5 rounded-md bg-surface-container-low border {{ $error ? 'border-error' : 'border-outline' }} text-body-md text-on-surface placeholder:text-on-surface-variant focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus:border-electric-blue transition-colors duration-state-change ease-state-change">

    @if ($hint && ! $error)
        <p class="font-body text-body-sm text-on-surface-variant">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="font-body text-body-sm text-error">{{ $error }}</p>
    @endif
</div>
