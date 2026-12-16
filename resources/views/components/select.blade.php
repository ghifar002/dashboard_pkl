@props([
    'name',
    'label',
    'options',               // array / collection: nilai => teks
    'id' => null,
    'value' => null,
    'required' => false,
    'placeholder' => null,   // teks opsi kosong paling atas, mis. "Pilih editor"
    'old' => true,
    'bare' => false,         // true = tanpa label/pesan (untuk toolbar filter); label tetap dibaca screen reader
])

@php
    $id = $id ?? $name;
    $current = $old ? old($name, $value) : $value;
    $error = $errors->first($name);
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'flex flex-col gap-1.5']) }}>
    <label for="{{ $id }}" class="{{ $bare ? 'sr-only' : 'font-label text-label-lg text-on-surface' }}">
        {{ $label }}@if ($required && ! $bare)<span class="text-error" aria-hidden="true"> *</span>@endif
    </label>

    <select id="{{ $id }}" name="{{ $name }}"
            @required($required)
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
            {{ $attributes->except('class') }}
            class="w-full px-3.5 py-2.5 rounded-md bg-surface-container-low border {{ $error ? 'border-error' : 'border-outline' }} text-body-md text-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus:border-electric-blue transition-colors duration-state-change ease-state-change">
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>

    @if ($error)
        <p id="{{ $id }}-error" class="font-body text-body-sm text-error">{{ $error }}</p>
    @endif
</div>
