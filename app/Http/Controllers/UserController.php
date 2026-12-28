<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\StoreUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Kelola pengguna (khusus SVP): tambah Editor atau SVP baru, dan hapus akun (mis. Editor yang resign).
 */
class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()->orderBy('name')->get();

        return view('users.index', [
            'supervisors' => $users->filter(fn (User $u) => $u->isSvp())->values(),
            'editors' => $users->filter(fn (User $u) => $u->isEditor())->values(),
            'roleOptions' => [
                Role::Editor->value => Role::Editor->label(),
                Role::Svp->value => Role::Svp->label(),
            ],
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::create($request->validated());

        return redirect()
            ->route('users.index')
            ->with('status', 'Akun '.$user->name.' ('.$user->role->label().') berhasil dibuat.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['status' => 'Anda tidak bisa menghapus akun yang sedang Anda pakai.']);
        }

        // Jaga agar selalu ada minimal satu SVP yang bisa masuk.
        if ($user->isSvp() && User::query()->where('role', Role::Svp->value)->count() <= 1) {
            return back()->withErrors(['status' => 'Supervisor terakhir tidak bisa dihapus.']);
        }

        $name = $user->name;
        $wasEditor = $user->isEditor();

        // Keluarkan akun itu dari perangkat yang sedang login (bila sesi disimpan di database).
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        // Video dan riwayat tetap ada: kolom pembuat/penanggung jawab/pelaku otomatis menjadi kosong.
        $user->delete();

        $message = 'Akun '.$name.' dihapus.';
        if ($wasEditor && ! User::query()->where('role', Role::Editor->value)->exists()) {
            $message .= ' Sekarang belum ada editor; tambahkan editor baru agar jadwal bisa dikerjakan.';
        }

        return redirect()->route('users.index')->with('status', $message);
    }
}
