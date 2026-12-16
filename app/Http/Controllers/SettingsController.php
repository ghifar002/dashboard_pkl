<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function show(): View
    {
        return view('settings.index');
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
