<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EditorSentController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\VideoWorkflowController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/pengaturan', [SettingsController::class, 'show'])->name('settings');
    Route::put('/pengaturan/profil', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('/pengaturan/password', [SettingsController::class, 'updatePassword'])->name('settings.password');

    // Detail video: SVP melihat semua, Editor hanya video yang ditugaskan kepadanya (lihat VideoPolicy).
    Route::get('/videos/{video}', [VideoController::class, 'show'])->name('videos.show');

    // ---- SVP ----
    Route::middleware('role:svp')->group(function () {
        Route::get('/jadwal', [VideoController::class, 'index'])->name('videos.index');
        Route::post('/jadwal', [VideoController::class, 'store'])->name('videos.store');
        Route::delete('/jadwal', [VideoController::class, 'bulkDestroy'])->name('videos.bulk-destroy');
        Route::put('/videos/{video}', [VideoController::class, 'update'])->name('videos.update');
        Route::delete('/videos/{video}', [VideoController::class, 'destroy'])->name('videos.destroy');
        Route::post('/videos/{video}/review', [VideoWorkflowController::class, 'review'])->name('videos.review');
        Route::get('/review', ReviewController::class)->name('review.index');

        // Kelola pengguna: tambah/hapus Editor atau SVP.
        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        // Progres sudah digabung ke Dashboard; alamat lama diarahkan ke sana.
        Route::redirect('/progres', '/dashboard');
    });

    // ---- Editor ----
    Route::middleware('role:editor')->group(function () {
        Route::get('/terkirim', EditorSentController::class)->name('sent');
        Route::post('/videos/{video}/mulai', [VideoWorkflowController::class, 'start'])->name('videos.start');
        Route::post('/videos/{video}/kirim', [VideoWorkflowController::class, 'submit'])->name('videos.submit');
    });
});
