<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load('bidang');
        $masihPasswordAwal = Hash::check((string) config('pkl.seed_password'), (string) $user->password);

        return view('profile.edit', [
            'user' => $user,
            'bidang' => Bidang::default(),
            'masihPasswordAwal' => $masihPasswordAwal,
            'daftarAnggota' => $user->isAdmin()
                ? User::query()->with('bidang')->orderBy('name')->get()
                : collect(),
            'jamMasuk' => Setting::jamMasuk(),
            'jamPulang' => Setting::jamPulang(),
            'toleransi' => Setting::toleransiTerlambat(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'asal_instansi' => ['nullable', 'string', 'max:255'],
            'nomor_induk' => ['nullable', 'string', 'max:50'],
            'tanggal_terdaftar' => ['required', 'date'],
        ]);

        $data['bidang_id'] = Bidang::default()->id;

        $user->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $masihPasswordAwal = Hash::check((string) config('pkl.seed_password'), (string) $user->password);

        $data = $request->validateWithBag('password', [
            'current_password' => $masihPasswordAwal
                ? ['nullable', 'current_password']
                : ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user->update(['password' => $data['password']]);

        return back()->with('success', 'Password berhasil diubah.');
    }

    /**
     * Reset password anggota PKL oleh admin (ke password custom atau password awal seeder).
     */
    public function resetMemberPassword(Request $request, User $member): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validateWithBag('adminMember', [
            'password' => ['nullable', 'string', Password::min(8)],
        ]);

        $passwordBaru = ! empty($data['password'])
            ? $data['password']
            : (string) config('pkl.seed_password');

        $member->update(['password' => $passwordBaru]);

        return back()->with('success', ! empty($data['password'])
            ? "Password {$member->name} berhasil diperbarui."
            : "Password {$member->name} berhasil direset ke password awal.");
    }

    /**
     * Mengaktifkan atau menonaktifkan akun anggota lain (khusus admin).
     */
    public function toggleMemberActive(Request $request, User $member): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        if ($member->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $member->update(['is_active' => ! $member->is_active]);

        return back()->with('success', $member->is_active
            ? "Akun {$member->name} diaktifkan kembali."
            : "Akun {$member->name} dinonaktifkan.");
    }
}
