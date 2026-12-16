@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <div class="flex items-center justify-center gap-3">
        <div class="w-11 h-11 rounded-md bg-primary flex items-center justify-center text-on-primary shrink-0">
            <span class="material-symbols-outlined text-headline-md" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">fast_forward</span>
        </div>
        <span class="font-headline text-headline-md text-on-surface">{{ config('app.name') }}</span>
    </div>

    <article class="rounded-lg bg-surface-container border border-outline-variant p-gutter-lg flex flex-col gap-gutter-lg">
        <header class="flex flex-col gap-1">
            <h1 class="font-headline text-headline-lg text-on-surface">Masuk</h1>
            <p class="font-body text-body-md text-on-surface-variant">Koordinasi video SVP dan Editor, semua di satu tempat.</p>
        </header>

        <form method="POST" action="{{ route('login.attempt') }}" class="flex flex-col gap-gutter-md">
            @csrf

            <x-input name="email" type="email" label="Email" required autocomplete="email" autofocus placeholder="nama@email.com" />
            <x-input name="password" type="password" label="Kata sandi" required autocomplete="current-password" />

            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                <input type="checkbox" name="remember" value="1" class="w-4 h-4 rounded border-outline bg-surface-container-low accent-primary cursor-pointer" @checked(old('remember'))>
                <span class="font-label text-label-md text-on-surface">Ingat saya di perangkat ini</span>
            </label>

            <x-button type="submit" icon="login" class="w-full">Masuk</x-button>
        </form>
    </article>
@endsection
