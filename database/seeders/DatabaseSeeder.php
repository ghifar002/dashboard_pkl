<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Membuat akun awal SVP dan Editor dari nilai SEED_* di .env.
     * Password kosong => dibuat acak dan ditampilkan SEKALI di terminal.
     * Aman dijalankan ulang: akun yang sudah ada tidak diubah.
     */
    public function run(): void
    {
        $this->seedUser(
            'SEED_SVP',
            Role::Svp,
            'Supervisor',
            'svp@pkl.test',
        );

        $this->seedUser(
            'SEED_EDITOR',
            Role::Editor,
            'Editor',
            'editor@pkl.test',
        );
    }

    private function seedUser(string $prefix, Role $role, string $defaultName, string $defaultEmail): void
    {
        $email = env($prefix.'_EMAIL', $defaultEmail);

        if (User::where('email', $email)->exists()) {
            $this->command?->warn("Akun {$email} sudah ada, dilewati.");

            return;
        }

        $password = env($prefix.'_PASSWORD') ?: Str::password(14, symbols: false);

        User::create([
            'name' => env($prefix.'_NAME', $defaultName),
            'email' => $email,
            'password' => $password,
            'role' => $role,
        ]);

        $this->command?->info("{$role->label()} dibuat: {$email} | password: {$password}");
    }
}
