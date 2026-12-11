<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LogbookController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\PresenceController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Autentikasi (khusus 5 anggota PKL, tanpa registrasi publik)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
    Route::redirect('/lupa-kata-sandi', '/login');
});

/*
|--------------------------------------------------------------------------
| Area Anggota PKL (aktivitas harian setara & transparan; pengaturan khusus admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    // Presensi bersama + aksi pribadi
    Route::get('/presensi', [PresenceController::class, 'index'])->name('presensi.index');
    Route::post('/presensi/check-in', [PresenceController::class, 'checkIn'])->name('presensi.check-in');
    Route::post('/presensi/check-out', [PresenceController::class, 'checkOut'])->name('presensi.check-out');
    Route::post('/presensi/status', [PresenceController::class, 'storeStatus'])->name('presensi.status');
    Route::put('/presensi/pengaturan', [PresenceController::class, 'updatePengaturan'])
        ->middleware('role:admin')
        ->name('presensi.pengaturan');
    Route::get('/presensi/{presence}/edit', [PresenceController::class, 'edit'])->name('presensi.edit');
    Route::put('/presensi/{presence}', [PresenceController::class, 'update'])->name('presensi.update');
    Route::delete('/presensi/{presence}', [PresenceController::class, 'destroy'])
        ->middleware('role:admin')
        ->name('presensi.destroy');

    // Logbook bersama + cetak
    Route::get('/logbooks/cetak', [LogbookController::class, 'cetak'])->name('logbooks.cetak');
    Route::resource('logbooks', LogbookController::class);

    // Notes PKL bersama
    Route::patch('/notes/{note}/pin', [NoteController::class, 'togglePin'])->name('notes.pin');
    Route::resource('notes', NoteController::class)->except(['show']);

    // Kalender terintegrasi
    Route::get('/kalender', CalendarController::class)->name('kalender.index');

    // Profil anggota & manajemen ringan khusus admin
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::put('/profil/anggota/{member}/reset-password', [ProfileController::class, 'resetMemberPassword'])
        ->middleware('role:admin')
        ->name('profile.members.reset-password');
    Route::patch('/profil/anggota/{member}/toggle-active', [ProfileController::class, 'toggleMemberActive'])
        ->middleware('role:admin')
        ->name('profile.members.toggle-active');
});
