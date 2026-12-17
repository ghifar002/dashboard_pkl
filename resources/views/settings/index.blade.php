@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <section aria-label="Judul halaman" class="flex flex-col gap-1">
        <h1 class="font-headline text-headline-lg text-on-surface text-balance">Pengaturan</h1>
        <p class="font-body text-body-lg text-on-surface-variant text-pretty">Ubah nama, email, dan kata sandi akun Anda.</p>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter-lg">
        <article class="rounded-lg bg-surface-container border border-outline-variant p-gutter-lg flex flex-col gap-gutter-md">
            <header class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-electric-blue text-headline-md" aria-hidden="true">person</span>
                <h2 class="font-headline text-headline-md text-on-surface">Profil</h2>
            </header>

            <form method="POST" action="{{ route('settings.profile') }}" class="flex flex-col gap-gutter-md">
                @csrf
                @method('PUT')

                <x-input id="profile_name" name="name" label="Nama" required autocomplete="name" :value="auth()->user()->name" />
                <x-input id="profile_email" name="email" type="email" label="Email" required autocomplete="email" :value="auth()->user()->email"
                         hint="Email dipakai untuk masuk." />
                <x-input id="profile_password" name="profile_password" type="password" label="Kata sandi saat ini" autocomplete="current-password"
                         hint="Diisi hanya jika Anda mengganti email." />

                <div class="flex items-center justify-between gap-3 pt-1">
                    <p class="font-body text-body-md text-on-surface-variant">
                        Peran: <span class="font-title text-title-md text-on-surface">{{ auth()->user()->role->label() }}</span>
                    </p>
                    <x-button type="submit" icon="save">Simpan Profil</x-button>
                </div>
            </form>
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
