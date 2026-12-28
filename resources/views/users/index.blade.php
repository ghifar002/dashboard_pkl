@extends('layouts.app')

@section('title', 'Pengguna')

@php
    $groups = [
        [
            'title' => 'Supervisor',
            'icon' => 'admin_panel_settings',
            'users' => $supervisors,
            'empty' => 'Belum ada supervisor.',
            'badge' => 'bg-primary-container text-on-primary-container',
        ],
        [
            'title' => 'Editor',
            'icon' => 'videocam',
            'users' => $editors,
            'empty' => 'Belum ada editor. Tambahkan editor agar jadwal video bisa dikerjakan.',
            'badge' => 'bg-secondary-container text-on-secondary-container',
        ],
    ];

    $dialogClasses = 'm-auto w-[min(34rem,calc(100vw-1.5rem))] max-h-[92vh] overflow-y-auto rounded-xl border border-outline-variant bg-surface-container p-0 text-on-surface shadow-2xl backdrop:bg-black/70 backdrop:backdrop-blur-sm';
@endphp

@section('content')
    <section aria-label="Judul halaman" class="flex flex-wrap items-start justify-between gap-gutter-md">
        <div class="flex flex-col gap-1 min-w-0">
            <h1 class="font-headline text-headline-lg text-on-surface text-balance">Pengguna</h1>
            <p class="font-body text-body-lg text-on-surface-variant text-pretty">
                Kelola siapa yang bisa masuk ke dashboard. Tambah editor atau supervisor baru, dan hapus akun yang sudah tidak dipakai.
            </p>
        </div>
        <x-button id="open-user-btn" icon="person_add" class="shrink-0" aria-haspopup="dialog">Tambah Pengguna</x-button>
    </section>

    @foreach ($groups as $group)
        <article class="rounded-lg bg-surface-container border border-outline-variant overflow-hidden">
            <header class="px-gutter-md py-gutter-md flex items-center gap-3 border-b border-outline-variant">
                <span class="material-symbols-outlined text-electric-blue" aria-hidden="true">{{ $group['icon'] }}</span>
                <h2 class="font-headline text-headline-md text-on-surface">{{ $group['title'] }}</h2>
                <span class="px-2.5 py-0.5 rounded-full bg-surface-container-high font-label text-label-md text-on-surface-variant tabular-nums">{{ $group['users']->count() }}</span>
            </header>

            @if ($group['users']->isEmpty())
                <div class="p-gutter-md">
                    <x-empty-state icon="group_off" :title="$group['empty']" />
                </div>
            @else
                <ul class="divide-y divide-outline-variant">
                    @foreach ($group['users'] as $person)
                        @php $isSelf = $person->is(auth()->user()); @endphp
                        <li class="px-gutter-md py-3 flex flex-col sm:flex-row sm:items-center gap-3">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <div class="w-10 h-10 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center font-label text-label-lg shrink-0" aria-hidden="true">{{ $person->initials() }}</div>
                                <div class="min-w-0">
                                    <p class="font-title text-title-md text-on-surface flex flex-wrap items-center gap-2">
                                        <span class="truncate">{{ $person->name }}</span>
                                        @if ($isSelf)
                                            <span class="px-2 py-0.5 rounded-full font-label text-label-md {{ $group['badge'] }}">Anda</span>
                                        @endif
                                    </p>
                                    <p class="font-body text-body-sm text-on-surface-variant break-all">{{ $person->email }}</p>
                                </div>
                            </div>

                            @if ($person->created_at)
                                <p class="font-body text-body-sm text-on-surface-variant sm:text-right shrink-0">
                                    Bergabung {{ $person->created_at->translatedFormat('d M Y') }}
                                </p>
                            @endif

                            <div class="sm:w-24 flex sm:justify-end shrink-0">
                                @unless ($isSelf)
                                    <x-button type="button" variant="ghost" size="sm" icon="delete" class="!text-error hover:!bg-error/10"
                                              data-delete-url="{{ route('users.destroy', $person) }}"
                                              data-delete-name="{{ $person->name }}"
                                              data-delete-role="{{ $person->role->label() }}">
                                        Hapus
                                    </x-button>
                                @endunless
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </article>
    @endforeach

    {{-- Tambah pengguna --}}
    <dialog id="user-dialog" aria-labelledby="user-title"
            @if ($errors->hasAny(['name', 'email', 'role', 'password'])) data-open-on-load @endif
            class="{{ $dialogClasses }}">
        <div class="p-gutter-lg flex flex-col gap-gutter-lg">
            <header class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-electric-blue text-headline-md" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">person_add</span>
                    <h2 id="user-title" class="font-headline text-headline-md text-on-surface">Tambah Pengguna</h2>
                </div>
                <button type="button" data-close-dialog aria-label="Tutup"
                        class="w-9 h-9 rounded-full flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-electric-blue">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
            </header>

            <form method="POST" action="{{ route('users.store') }}" class="flex flex-col gap-gutter-md" autocomplete="off">
                @csrf

                <x-input name="name" label="Nama" required maxlength="100" placeholder="Nama lengkap" autocomplete="off" />
                <x-input name="email" type="email" label="Email (untuk login)" required placeholder="nama@perusahaan.com" autocomplete="off" />
                <x-select name="role" label="Peran" required :options="$roleOptions" value="editor" />

                <div class="flex flex-col gap-2">
                    <x-input id="new-user-password" name="password" type="password" label="Kata sandi awal" required autocomplete="new-password"
                             hint="Minimal 8 karakter. Sampaikan ke yang bersangkutan; ia bisa menggantinya sendiri di Pengaturan." />
                    <div class="flex flex-wrap gap-2">
                        <x-button type="button" id="gen-password" variant="secondary" size="sm" icon="autorenew">Buat acak</x-button>
                        <x-button type="button" id="toggle-password" variant="ghost" size="sm" icon="visibility">Tampilkan</x-button>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-1">
                    <x-button type="button" variant="ghost" data-close-dialog>Batal</x-button>
                    <x-button type="submit" icon="person_add">Buat Akun</x-button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- Konfirmasi hapus --}}
    <dialog id="delete-dialog" aria-labelledby="delete-title" class="{{ $dialogClasses }}">
        <form id="delete-form" method="POST" action="" class="p-gutter-lg flex flex-col gap-gutter-md">
            @csrf
            @method('DELETE')

            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined text-error text-headline-md shrink-0" aria-hidden="true">warning</span>
                <div class="flex flex-col gap-2 min-w-0">
                    <h2 id="delete-title" class="font-headline text-headline-md text-on-surface text-balance">Hapus akun <span id="delete-name" class="break-words"></span>?</h2>
                    <p class="font-body text-body-md text-on-surface-variant text-pretty">
                        <span id="delete-role"></span> ini tidak akan bisa masuk lagi. Video dan riwayat yang pernah ia tangani tetap ada,
                        hanya namanya yang tampil sebagai "Pengguna dihapus". Tindakan ini tidak bisa dibatalkan.
                    </p>
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <x-button type="button" variant="ghost" data-close-dialog>Batal</x-button>
                <x-button type="submit" variant="danger" icon="delete">Hapus Akun</x-button>
            </div>
        </form>
    </dialog>

    <script>
        (function () {
            var userDialog = document.getElementById('user-dialog');
            var deleteDialog = document.getElementById('delete-dialog');

            function wire(dlg) {
                dlg.addEventListener('click', function (e) {
                    if (e.target === dlg || e.target.closest('[data-close-dialog]')) dlg.close();
                });
            }
            wire(userDialog);
            wire(deleteDialog);

            document.getElementById('open-user-btn').addEventListener('click', function () {
                if (!userDialog.open) userDialog.showModal();
            });
            if (userDialog.hasAttribute('data-open-on-load')) userDialog.showModal();

            // Hapus: isi nama dan alamat form dari tombol yang diklik.
            document.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-delete-url]');
                if (!btn) return;
                document.getElementById('delete-form').setAttribute('action', btn.getAttribute('data-delete-url'));
                document.getElementById('delete-name').textContent = btn.getAttribute('data-delete-name');
                document.getElementById('delete-role').textContent = btn.getAttribute('data-delete-role');
                deleteDialog.showModal();
            });

            // Kata sandi: buat acak (huruf dan angka yang mudah dibedakan) dan tampilkan/sembunyikan.
            var pw = document.getElementById('new-user-password');
            var toggle = document.getElementById('toggle-password');

            function setVisible(show) {
                pw.type = show ? 'text' : 'password';
                var spans = toggle.querySelectorAll('span');
                spans[0].textContent = show ? 'visibility_off' : 'visibility';
                spans[spans.length - 1].textContent = show ? 'Sembunyikan' : 'Tampilkan';
            }

            document.getElementById('gen-password').addEventListener('click', function () {
                var chars = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                var buf = new Uint32Array(12);
                crypto.getRandomValues(buf);
                var out = '';
                for (var i = 0; i < buf.length; i++) out += chars[buf[i] % chars.length];
                pw.value = out;
                setVisible(true);
            });

            toggle.addEventListener('click', function () { setVisible(pw.type === 'password'); });
        })();
    </script>
@endsection
