<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function show(): View
    {
        return view('settings.index');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Email disimpan huruf kecil agar tidak ada akun ganda karena beda kapitalisasi.
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $emailChanged = $request->input('email') !== Str::lower($user->email);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            // Email dipakai untuk login, jadi mengganti email meminta kata sandi saat ini.
            'profile_password' => [Rule::requiredIf($emailChanged), 'nullable', 'current_password'],
        ]);

        $user->update([
            'name' => trim($data['name']),
            'email' => $data['email'],
        ]);

        return redirect()
            ->route('settings')
            ->with('status', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        // Cast 'hashed' pada model User yang melakukan hashing.
        $request->user()->update(['password' => $data['password']]);

        return redirect()
            ->route('settings')
            ->with('status', 'Kata sandi berhasil diganti.');
    }
}
