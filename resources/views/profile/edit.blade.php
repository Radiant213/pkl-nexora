@extends('layouts.app')

@section('title', 'Profil')
@section('page-title', 'Profil Anggota')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Informasi Profil & Penempatan --}}
        <div class="lg:col-span-7">
            <div class="nx-card overflow-hidden">
                <div class="nx-card-header">
                    <div class="flex items-center gap-2">
                        <x-icon name="user-circle" class="w-4.5 h-4.5 text-nexora-primary" />
                        <h2 class="text-sm font-bold text-nexora-text">Informasi Profil &amp; Penempatan</h2>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($user->google_id)
                            <span class="badge-status badge-soft-success">Google Terhubung</span>
                        @else
                            <span class="badge-status badge-soft-secondary">Google Belum Tertaut</span>
                        @endif
                        @if ($user->isAdmin())
                            <span class="badge-status badge-soft-info">Admin</span>
                        @endif
                    </div>
                </div>

                <div class="p-5 sm:p-6">
                    <form action="{{ route('profile.update') }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')

                        @php
                            $tanggalTerdaftar = $user->tanggal_terdaftar ?? $user->created_at;
                        @endphp

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="username" class="block text-xs font-semibold text-nexora-text mb-1">Username</label>
                                <input type="text" id="username" name="username"
                                       value="{{ old('username', $user->username) }}" required
                                       class="nx-input @error('username') border-[#9A3B48] dark:border-[#F09EA9] @enderror">
                                @error('username')
                                    <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="tanggal_terdaftar" class="block text-xs font-semibold text-nexora-text mb-1">Terdaftar Sejak</label>
                                <input type="date" id="tanggal_terdaftar" name="tanggal_terdaftar"
                                       value="{{ old('tanggal_terdaftar', $tanggalTerdaftar?->format('Y-m-d')) }}" required
                                       class="nx-input @error('tanggal_terdaftar') border-[#9A3B48] dark:border-[#F09EA9] @enderror">
                                @error('tanggal_terdaftar')
                                    <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                                @enderror
                                @if ($tanggalTerdaftar)
                                    <p class="text-xs text-nexora-muted mt-1">{{ $tanggalTerdaftar->translatedFormat('d F Y') }}</p>
                                @endif
                            </div>

                            <div>
                                <label for="name" class="block text-xs font-semibold text-nexora-text mb-1">Nama Anggota</label>
                                <input type="text" id="name" name="name"
                                       value="{{ old('name', $user->name) }}" required
                                       class="nx-input @error('name') border-[#9A3B48] dark:border-[#F09EA9] @enderror">
                                @error('name')
                                    <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="email" class="block text-xs font-semibold text-nexora-text mb-1">Email</label>
                                <input type="email" id="email" name="email"
                                       value="{{ old('email', $user->email) }}" placeholder="Belum diisi"
                                       class="nx-input @error('email') border-[#9A3B48] dark:border-[#F09EA9] @enderror">
                                @error('email')
                                    <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <span class="block text-xs font-semibold text-nexora-text mb-1.5">Bidang Penempatan</span>
                                <div class="inline-flex items-center gap-2 rounded-xl border border-nexora-primary/30 bg-nexora-tint/60 px-3.5 py-2 text-xs font-semibold text-nexora-primary">
                                    <x-icon name="building" class="w-4 h-4 shrink-0" />
                                    <span>Bidang Aplikasi Informatika (APTIKA)</span>
                                </div>
                            </div>

                            <div>
                                <label for="asal_instansi" class="block text-xs font-semibold text-nexora-text mb-1">Asal Sekolah / Kampus</label>
                                <input type="text" id="asal_instansi" name="asal_instansi"
                                       value="{{ old('asal_instansi', $user->asal_instansi) }}"
                                       class="nx-input @error('asal_instansi') border-[#9A3B48] dark:border-[#F09EA9] @enderror">
                                @error('asal_instansi')
                                    <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="nomor_induk" class="block text-xs font-semibold text-nexora-text mb-1">NIS / NIM</label>
                                <input type="text" id="nomor_induk" name="nomor_induk"
                                       value="{{ old('nomor_induk', $user->nomor_induk) }}"
                                       class="nx-input @error('nomor_induk') border-[#9A3B48] dark:border-[#F09EA9] @enderror">
                                @error('nomor_induk')
                                    <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <button type="submit" class="nx-btn-primary">
                                <x-icon name="save" class="w-4 h-4" />
                                <span>Simpan Perubahan</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Ganti / Atur Password --}}
        <div class="lg:col-span-5">
            <div class="nx-card overflow-hidden">
                <div class="nx-card-header">
                    <div class="flex items-center gap-2">
                        <x-icon name="key" class="w-4.5 h-4.5 text-nexora-primary" />
                        <h2 class="text-sm font-bold text-nexora-text">{{ $masihPasswordAwal ? 'Atur Password Pribadi' : 'Ganti Password' }}</h2>
                    </div>
                </div>

                <div class="p-5 sm:p-6">
                    @if ($masihPasswordAwal)
                        <div class="flex items-start gap-2.5 rounded-xl border border-[#CEDEF2] dark:border-[#314661] bg-[#E6EEF8]/65 dark:bg-[#1E2B3B]/70 px-3.5 py-2.5 text-xs text-[#355A82] dark:text-[#97C1EB] mb-4">
                            <x-icon name="info" class="w-4 h-4 shrink-0 mt-0.5" />
                            <span>Anda masih menggunakan password awal. Silakan atur password pribadi agar dapat login manual tanpa Google.</span>
                        </div>
                    @endif

                    <form action="{{ route('profile.password') }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="current_password" class="block text-xs font-semibold text-nexora-text mb-1">
                                Password Saat Ini
                                @if ($masihPasswordAwal)
                                    <span class="font-normal text-nexora-muted">(opsional)</span>
                                @endif
                            </label>
                            <input type="password" id="current_password" name="current_password"
                                   @required(! $masihPasswordAwal)
                                   class="nx-input @error('current_password', 'password') border-[#9A3B48] dark:border-[#F09EA9] @enderror">
                            @error('current_password', 'password')
                                <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-xs font-semibold text-nexora-text mb-1">Password Baru</label>
                            <input type="password" id="password" name="password" required
                                   class="nx-input @error('password', 'password') border-[#9A3B48] dark:border-[#F09EA9] @enderror">
                            @error('password', 'password')
                                <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-semibold text-nexora-text mb-1">Konfirmasi Password Baru</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" required class="nx-input">
                        </div>

                        <button type="submit" class="w-full nx-btn-outline-primary">
                            <x-icon name="shield" class="w-4 h-4" />
                            <span>Perbarui Password</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @if ($user->isAdmin())
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mt-6">
            {{-- Pengaturan Jam Kerja Bersama --}}
            <div class="lg:col-span-4">
                <div class="nx-card overflow-hidden h-full">
                    <div class="nx-card-header">
                        <div class="flex items-center gap-2">
                            <x-icon name="sliders" class="w-4.5 h-4.5 text-nexora-primary" />
                            <h2 class="text-sm font-bold text-nexora-text">Pengaturan Jam Kerja</h2>
                        </div>
                    </div>

                    <div class="p-5 sm:p-6">
                        <form action="{{ route('presensi.pengaturan') }}" method="POST" class="space-y-4">
                            @csrf
                            @method('PUT')

                            <div>
                                <label for="admin_jam_masuk" class="block text-xs font-semibold text-nexora-text mb-1">Jam Masuk (WIB)</label>
                                <input type="time" id="admin_jam_masuk" name="jam_masuk"
                                       value="{{ old('jam_masuk', $jamMasuk) }}" required
                                       class="nx-input @error('jam_masuk') border-[#9A3B48] dark:border-[#F09EA9] @enderror">
                                @error('jam_masuk')
                                    <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="admin_jam_pulang" class="block text-xs font-semibold text-nexora-text mb-1">Jam Pulang (WIB)</label>
                                <input type="time" id="admin_jam_pulang" name="jam_pulang"
                                       value="{{ old('jam_pulang', $jamPulang) }}" required
                                       class="nx-input @error('jam_pulang') border-[#9A3B48] dark:border-[#F09EA9] @enderror">
                                @error('jam_pulang')
                                    <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="admin_toleransi_terlambat" class="block text-xs font-semibold text-nexora-text mb-1">Toleransi Keterlambatan (menit)</label>
                                <input type="number" id="admin_toleransi_terlambat" name="toleransi_terlambat"
                                       min="0" max="180" value="{{ old('toleransi_terlambat', $toleransi) }}" required
                                       class="nx-input @error('toleransi_terlambat') border-[#9A3B48] dark:border-[#F09EA9] @enderror">
                                @error('toleransi_terlambat')
                                    <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit" class="w-full nx-btn-primary">
                                <x-icon name="save" class="w-4 h-4" />
                                <span>Simpan Jam Kerja</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Manajemen Ringan Anggota PKL --}}
            <div class="lg:col-span-8">
                <div class="nx-card overflow-hidden h-full">
                    <div class="nx-card-header">
                        <div class="flex items-center gap-2">
                            <x-icon name="users" class="w-4.5 h-4.5 text-nexora-primary" />
                            <h2 class="text-sm font-bold text-nexora-text">Manajemen Anggota PKL (Admin)</h2>
                        </div>
                        <span class="text-xs text-nexora-muted">Kosongkan password untuk reset ke default</span>
                    </div>

                    @if ($errors->adminMember->any())
                        <div class="px-5 py-3 border-b border-nexora-border bg-[#FFF5F6] dark:bg-[#2E1A1F] text-xs font-medium text-[#9A3B48] dark:text-[#F09EA9]">
                            {{ $errors->adminMember->first() }}
                        </div>
                    @endif

                    <div class="overflow-x-auto">
                        <table class="nx-table">
                            <thead>
                                <tr>
                                    <th>Anggota</th>
                                    <th>Email &amp; Google</th>
                                    <th class="text-center">Status</th>
                                    <th>Reset Password</th>
                                    <th class="text-center">Akses</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($daftarAnggota as $member)
                                    <tr>
                                        <td>
                                            <div class="font-semibold text-sm">{{ $member->name }}</div>
                                            <div class="text-xs text-nexora-muted mt-0.5">
                                                <code class="px-1.5 py-0.5 rounded bg-nexora-surface-alt text-[11px]">{{ $member->username }}</code> · {{ $member->role->label() }}
                                            </div>
                                        </td>
                                        <td class="text-xs">
                                            <div class="text-nexora-text">{{ $member->email ?? '—' }}</div>
                                            <div class="mt-0.5 {{ $member->google_id ? 'text-[#2F684A] dark:text-[#8CD3AD]' : 'text-nexora-muted' }}">
                                                {{ $member->google_id ? 'Google tertaut' : 'Belum tertaut Google' }}
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            @if ($member->is_active)
                                                <span class="badge-status badge-soft-success">Aktif</span>
                                            @else
                                                <span class="badge-status badge-soft-danger">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td>
                                            <form action="{{ route('profile.members.reset-password', $member) }}" method="POST"
                                                  class="flex items-center gap-1.5"
                                                  onsubmit="return confirm('Reset password untuk {{ addslashes($member->name) }}?')">
                                                @csrf
                                                @method('PUT')
                                                <input type="password" name="password" minlength="8"
                                                       placeholder="Kosong = default"
                                                       class="nx-input-sm min-w-[130px] py-1.5 text-xs">
                                                <button type="submit" class="nx-btn-outline-primary py-1.5 px-3 text-xs shrink-0">Reset</button>
                                            </form>
                                        </td>
                                        <td class="text-center">
                                            @if ($member->id !== $user->id)
                                                <form action="{{ route('profile.members.toggle-active', $member) }}" method="POST"
                                                      onsubmit="return confirm('{{ $member->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ addslashes($member->name) }}?')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="{{ $member->is_active ? 'nx-btn-danger-soft' : 'nx-btn-success-soft py-1.5 px-3 text-xs' }}">
                                                        {{ $member->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-xs text-nexora-muted">Anda</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
