@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <section aria-label="Judul halaman" class="flex flex-col gap-1">
        <h1 class="font-headline text-headline-lg text-on-surface text-balance">Pengaturan</h1>
        <p class="font-body text-body-lg text-on-surface-variant text-pretty">Kelola akun Anda.</p>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter-lg">
        <article class="rounded-lg bg-surface-container border border-outline-variant p-gutter-lg flex flex-col gap-gutter-md">
            <header class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">person</span>
                <h2 class="font-headline text-headline-md text-on-surface">Profil</h2>
            </header>

            <dl class="flex flex-col">
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <dt class="font-body text-body-md text-on-surface-variant">Nama</dt>
                    <dd class="font-title text-title-md text-on-surface">{{ auth()->user()->name }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5 border-t border-outline-variant">
                    <dt class="font-body text-body-md text-on-surface-variant">Email</dt>
                    <dd class="font-title text-title-md text-on-surface break-all text-right">{{ auth()->user()->email }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5 border-t border-outline-variant">
                    <dt class="font-body text-body-md text-on-surface-variant">Peran</dt>
                    <dd class="font-title text-title-md text-on-surface">{{ auth()->user()->role->label() }}</dd>
                </div>
            </dl>
        </article>

        <article class="rounded-lg bg-surface-container border border-outline-variant p-gutter-lg flex flex-col gap-gutter-md">
            <header class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">lock</span>
                <h2 class="font-headline text-headline-md text-on-surface">Ganti kata sandi</h2>
            </header>

            <form method="POST" action="{{ route('settings.password') }}" class="flex flex-col gap-gutter-md">
                @csrf
                @method('PUT')

                <x-input name="current_password" type="password" label="Kata sandi saat ini" required autocomplete="current-password" />
                <x-input name="password" type="password" label="Kata sandi baru" required autocomplete="new-password" hint="Minimal 8 karakter." />
                <x-input id="password_confirmation" name="password_confirmation" type="password" label="Ulangi kata sandi baru" required autocomplete="new-password" />

                <div class="flex justify-end">
                    <x-button type="submit" icon="save">Simpan Kata Sandi</x-button>
                </div>
            </form>
        </article>
    </div>
@endsection
