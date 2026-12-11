<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Memvalidasi email Google terhadap whitelist anggota PKL di tabel users,
     * menyimpan google_id & avatar (jika kosong), lalu login dengan remember=true.
     */
    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()->route('login')
                ->withErrors(['login' => 'Autentikasi Google dibatalkan. Silakan coba lagi atau masuk menggunakan username/email.']);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')
                ->withErrors(['login' => 'Gagal memverifikasi akun Google. Silakan coba lagi.']);
        }

        $email = mb_strtolower(trim((string) $googleUser->getEmail()));

        if ($email === '') {
            return redirect()->route('login')
                ->withErrors(['login' => 'Akun Google tidak menyertakan alamat email yang valid.']);
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if ($user === null) {
            return redirect()->route('login')
                ->withErrors(['login' => 'Email Google ('.$email.') tidak terdaftar dalam whitelist anggota PKL Diskominfo Banyumas.']);
        }

        if (! $user->is_active) {
            return redirect()->route('login')
                ->withErrors(['login' => 'Akun Anda telah dinonaktifkan. Hubungi admin.']);
        }

        $updates = [
            'google_id' => $googleUser->getId(),
        ];

        if (blank($user->avatar) && filled($googleUser->getAvatar())) {
            $updates['avatar'] = $googleUser->getAvatar();
        }

        $user->forceFill($updates)->save();

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
