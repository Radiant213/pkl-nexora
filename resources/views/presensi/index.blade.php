@extends('layouts.app')

@section('title', 'Presensi')
@section('page-title', 'Presensi Bersama')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
        {{-- Kartu Presensi Pribadi Hari Ini --}}
        <div class="lg:col-span-7">
            <div class="nx-card h-full p-5 sm:p-6 flex flex-col justify-between gap-5">
                <div>
                    <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-nexora-text">Presensi Hari Ini</h2>
                            <p class="text-xs text-nexora-muted mt-0.5">
                                {{ now()->translatedFormat('l, d F Y') }} · Masuk {{ $jamMasuk }} WIB (toleransi {{ $toleransi }} mnt) · Pulang {{ $jamPulang }} WIB
                            </p>
                        </div>

                        @if ($presensiHariIni)
                            <span class="badge-status {{ $presensiHariIni->status->badgeClass() }}">
                                <x-icon name="check-circle" class="w-3.5 h-3.5" />
                                <span>{{ $presensiHariIni->status->value }}</span>
                            </span>
                        @else
                            <span class="badge-status badge-soft-secondary">Belum Presensi</span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-3 mb-4">
                        <div class="rounded-xl border border-nexora-border bg-nexora-surface-alt/65 p-3.5">
                            <div class="flex items-center gap-1.5 text-xs text-nexora-muted mb-1">
                                <x-icon name="clock" class="w-3.5 h-3.5 text-nexora-primary" />
                                <span>Jam Masuk</span>
                            </div>
                            <div class="text-lg sm:text-xl font-bold text-nexora-text tabular-nums">
                                {{ $presensiHariIni?->jamMasukSingkat() ? $presensiHariIni->jamMasukSingkat().' WIB' : '—' }}
                            </div>
                        </div>

                        <div class="rounded-xl border border-nexora-border bg-nexora-surface-alt/65 p-3.5">
                            <div class="flex items-center gap-1.5 text-xs text-nexora-muted mb-1">
                                <x-icon name="clock" class="w-3.5 h-3.5 text-nexora-primary" />
                                <span>Jam Pulang</span>
                            </div>
                            <div class="text-lg sm:text-xl font-bold text-nexora-text tabular-nums">
                                {{ $presensiHariIni?->jamPulangSingkat() ? $presensiHariIni->jamPulangSingkat().' WIB' : '—' }}
                            </div>
                        </div>
                    </div>
                </div>

                @if (! $presensiHariIni)
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                @click="$dispatch('open-modal', 'modal-checkin')"
                                class="nx-btn-primary"
                            >
                                <x-icon name="fingerprint" class="w-4 h-4" />
                                <span>Check-in Sekarang</span>
                            </button>
                            <span class="text-xs text-nexora-muted">Dilengkapi kamera depan &amp; upload foto opsional</span>
                        </div>
                        @error('foto_masuk')
                            <p class="text-xs font-medium text-[#9A3B48] dark:text-[#F09EA9]">{{ $message }}</p>
                        @enderror
                    </div>
                @elseif ($presensiHariIni->jam_masuk && ! $presensiHariIni->sudahCheckOut())
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2.5">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <button
                                    type="button"
                                    @click="$dispatch('open-modal', 'modal-checkout')"
                                    class="nx-btn-success-soft"
                                >
                                    <x-icon name="logout" class="w-4 h-4" />
                                    <span>Check-out Sekarang</span>
                                </button>
                                <span class="text-xs text-nexora-muted">Dibuka mulai pukul {{ $jamPulang }} WIB</span>
                            </div>

                            <a href="{{ route('presensi.edit', $presensiHariIni) }}" class="nx-btn-secondary py-2 px-3 text-xs">
                                <x-icon name="pencil" class="w-3.5 h-3.5" />
                                <span>Edit</span>
                            </a>
                        </div>
                        @error('foto_pulang')
                            <p class="text-xs font-medium text-[#9A3B48] dark:text-[#F09EA9]">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <div class="inline-flex items-center gap-2 text-xs font-medium text-nexora-muted">
                            <x-icon name="check-circle" class="w-4 h-4 text-[#2F684A] dark:text-[#8CD3AD]" />
                            <span>{{ $presensiHariIni->sudahCheckOut() ? 'Presensi hari ini telah selesai.' : 'Status hari ini: '.$presensiHariIni->status->value.'.' }}</span>
                        </div>
                        <a href="{{ route('presensi.edit', $presensiHariIni) }}" class="nx-btn-secondary py-1.5 px-3 text-xs">
                            <x-icon name="pencil" class="w-3.5 h-3.5" />
                            <span>Edit Presensi Hari Ini</span>
                        </a>
                    </div>
                @endif
            </div>
        </div>

        {{-- Form Catat Izin / Sakit + Pengaturan Jam Kerja (Admin) --}}
        <div class="lg:col-span-5">
            <div class="nx-card h-full overflow-hidden flex flex-col">
                <div class="nx-card-header">
                    <div class="flex items-center gap-2">
                        <x-icon name="envelope" class="w-4.5 h-4.5 text-nexora-primary" />
                        <h2 class="text-sm font-bold text-nexora-text">Catat Izin / Sakit</h2>
                    </div>

                    @if (auth()->user()->isAdmin())
                        <button
                            type="button"
                            @click="$dispatch('open-modal', 'modal-jam-kerja')"
                            class="nx-btn-secondary py-1.5 px-3 text-xs"
                        >
                            <x-icon name="sliders" class="w-3.5 h-3.5" />
                            <span>Jam Kerja</span>
                        </button>
                    @endif
                </div>

                <div class="p-5 flex-1">
                    <form action="{{ route('presensi.status') }}" method="POST" class="space-y-3.5">
                        @csrf

                        <div>
                            <label for="status_tanggal" class="block text-xs font-semibold text-nexora-text mb-1">Tanggal</label>
                            <input
                                type="date"
                                id="status_tanggal"
                                name="tanggal"
                                value="{{ old('tanggal', today()->toDateString()) }}"
                                required
                                class="nx-input-sm @error('tanggal') border-[#9A3B48] dark:border-[#F09EA9] @enderror"
                            >
                            @error('tanggal')
                                <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <span class="block text-xs font-semibold text-nexora-text mb-1.5">Status Kehadiran</span>
                            <x-custom-radio
                                name="status"
                                :options="['Izin' => 'Izin', 'Sakit' => 'Sakit', 'Tanpa Keterangan' => 'Tanpa Ket.']"
                                :selected="old('status', 'Izin')"
                                size="sm"
                                :required="true"
                            />
                            @error('status')
                                <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="status_keterangan" class="block text-xs font-semibold text-nexora-text mb-1">Keterangan</label>
                            <input
                                type="text"
                                id="status_keterangan"
                                name="keterangan"
                                value="{{ old('keterangan') }}"
                                placeholder="Tuliskan alasan izin atau sakit..."
                                class="nx-input-sm @error('keterangan') border-[#9A3B48] dark:border-[#F09EA9] @enderror"
                            >
                            @error('keterangan')
                                <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="w-full nx-btn-outline-primary py-2">
                            <x-icon name="check" class="w-4 h-4" />
                            <span>Simpan Status</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Riwayat Presensi --}}
    <div class="nx-card p-4 sm:p-5 mb-6">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-3 border-b border-nexora-border/70">
            <span class="text-xs font-semibold text-nexora-muted">Filter Riwayat Presensi</span>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-nexora-primary/30 bg-nexora-tint/60 px-3 py-1 text-xs font-semibold text-nexora-primary">
                <x-icon name="building" class="w-3.5 h-3.5 shrink-0" />
                <span>Bidang Aplikasi Informatika (APTIKA)</span>
            </span>
        </div>

        <form method="GET" action="{{ route('presensi.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-3">
                <label class="block text-xs font-medium text-nexora-muted mb-1">Tanggal</label>
                <input type="date" name="tanggal" value="{{ $filter['tanggal'] ?? '' }}" class="nx-input-sm">
            </div>

            <div class="lg:col-span-3">
                <label class="block text-xs font-medium text-nexora-muted mb-1">Periode</label>
                <x-custom-select
                    name="periode"
                    :options="$daftarPeriode"
                    :selected="$filter['periode'] ?? ''"
                    placeholder="Semua Periode"
                    size="sm"
                />
            </div>

            <div class="lg:col-span-4">
                <label class="block text-xs font-medium text-nexora-muted mb-1">Anggota</label>
                <x-custom-select
                    name="user_id"
                    :options="$daftarAnggota->pluck('name', 'id')->all()"
                    :selected="$filter['user_id'] ?? ''"
                    placeholder="Semua Anggota"
                    size="sm"
                />
            </div>

            <div class="lg:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 nx-btn-primary py-2 text-xs">
                    <x-icon name="filter" class="w-3.5 h-3.5" />
                    <span>Filter</span>
                </button>
                <a href="{{ route('presensi.index') }}" title="Reset" class="nx-btn-secondary py-2 px-3 text-xs">
                    <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel Riwayat Presensi Bersama --}}
    <div class="nx-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="nx-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nama Anggota</th>
                        <th>Bidang</th>
                        <th class="text-center">Jam Masuk</th>
                        <th class="text-center">Jam Pulang</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Foto</th>
                        <th>Keterangan</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($presences as $row)
                        <tr>
                            <td class="text-xs whitespace-nowrap">{{ $row->tanggal->translatedFormat('d F Y') }}</td>
                            <td class="font-semibold whitespace-nowrap">{{ $row->user->name }}</td>
                            <td class="text-xs text-nexora-muted">{{ $row->user->bidangPenempatan()->nama_bidang }}</td>
                            <td class="text-center text-xs tabular-nums whitespace-nowrap">{{ $row->jamMasukSingkat() ? $row->jamMasukSingkat().' WIB' : '—' }}</td>
                            <td class="text-center text-xs tabular-nums whitespace-nowrap">{{ $row->jamPulangSingkat() ? $row->jamPulangSingkat().' WIB' : '—' }}</td>
                            <td class="text-center">
                                <span class="badge-status {{ $row->status->badgeClass() }}">
                                    {{ $row->status->value }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if ($row->foto_masuk || $row->foto_pulang)
                                    <div class="inline-flex items-center gap-2">
                                        @if ($row->foto_masuk)
                                            <button
                                                type="button"
                                                title="Lihat Foto Check-in"
                                                @click="$dispatch('open-modal', {
                                                    name: 'modal-lightbox-foto',
                                                    url: @js($row->fotoMasukUrl()),
                                                    title: @js('Foto Check-in — ' . $row->user->name),
                                                    subtitle: @js($row->tanggal->translatedFormat('d F Y') . ' · ' . $row->jamMasukSingkat() . ' WIB')
                                                })"
                                                class="group relative w-10 h-10 rounded-lg overflow-hidden border border-nexora-border ring-1 ring-nexora-primary/20 hover:ring-2 hover:ring-nexora-primary transition-all cursor-pointer shrink-0"
                                            >
                                                <img src="{{ $row->fotoMasukUrl() }}" alt="Foto masuk {{ $row->user->name }}" class="w-full h-full object-cover">
                                                <span class="absolute bottom-0 inset-x-0 bg-black/60 text-white text-[9px] font-bold leading-tight py-0.5">Masuk</span>
                                            </button>
                                        @endif
                                        @if ($row->foto_pulang)
                                            <button
                                                type="button"
                                                title="Lihat Foto Check-out"
                                                @click="$dispatch('open-modal', {
                                                    name: 'modal-lightbox-foto',
                                                    url: @js($row->fotoPulangUrl()),
                                                    title: @js('Foto Check-out — ' . $row->user->name),
                                                    subtitle: @js($row->tanggal->translatedFormat('d F Y') . ' · ' . $row->jamPulangSingkat() . ' WIB')
                                                })"
                                                class="group relative w-10 h-10 rounded-lg overflow-hidden border border-[#CFE3D6] dark:border-[#2C5340] ring-1 ring-[#2F684A]/20 hover:ring-2 hover:ring-[#2F684A] transition-all cursor-pointer shrink-0"
                                            >
                                                <img src="{{ $row->fotoPulangUrl() }}" alt="Foto pulang {{ $row->user->name }}" class="w-full h-full object-cover">
                                                <span class="absolute bottom-0 inset-x-0 bg-[#1B3328]/80 text-white text-[9px] font-bold leading-tight py-0.5">Pulang</span>
                                            </button>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-nexora-muted">—</span>
                                @endif
                            </td>
                            <td class="text-xs text-nexora-muted">{{ $row->keterangan ?? '—' }}</td>
                            <td class="text-center">
                                @if (auth()->user()->can('update', $row) || auth()->user()->can('delete', $row))
                                    <div class="inline-flex items-center gap-1.5">
                                        @can('update', $row)
                                            <a href="{{ route('presensi.edit', $row) }}" title="Edit" class="rounded-lg border border-nexora-border p-1.5 text-nexora-muted hover:text-nexora-primary hover:bg-nexora-tint/60 transition-colors">
                                                <x-icon name="pencil" class="w-3.5 h-3.5" />
                                            </a>
                                        @endcan
                                        @can('delete', $row)
                                            <button
                                                type="button"
                                                title="Hapus"
                                                @click="$dispatch('open-modal', {
                                                    name: 'modal-confirm-delete',
                                                    action: @js(route('presensi.destroy', $row)),
                                                    message: @js('Yakin ingin menghapus data presensi ' . $row->user->name . ' pada ' . $row->tanggal->translatedFormat('d F Y') . '?')
                                                })"
                                                class="rounded-lg border border-nexora-border p-1.5 text-nexora-muted hover:text-[#9A3B48] dark:hover:text-[#F09EA9] hover:bg-[#F8E4E6]/60 dark:hover:bg-[#3A2026] transition-colors cursor-pointer"
                                            >
                                                <x-icon name="trash" class="w-3.5 h-3.5" />
                                            </button>
                                        @endcan
                                    </div>
                                @else
                                    <span class="text-xs text-nexora-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 px-4 text-center text-nexora-muted">
                                <x-icon name="calendar" class="w-8 h-8 mx-auto mb-2 opacity-50" />
                                <div class="text-sm font-semibold text-nexora-text mb-0.5">Belum ada data presensi</div>
                                <div class="text-xs">Tidak ditemukan data presensi sesuai filter yang dipilih.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($presences->hasPages())
            <div class="px-5 py-4 border-t border-nexora-border">
                {{ $presences->links() }}
            </div>
        @endif
    </div>

    @include('presensi._modals')

    {{-- Modal Lightbox Preview Foto Presensi --}}
    <x-modal name="modal-lightbox-foto" title="Preview Foto Presensi" maxWidth="2xl">
        <div class="rounded-xl border border-nexora-border bg-nexora-surface-alt p-2 flex items-center justify-center">
            <img :src="payload.url || ''" alt="Foto Presensi" class="max-h-[70vh] w-auto rounded-lg object-contain">
        </div>
    </x-modal>

    @if (auth()->user()->isAdmin())
        {{-- Modal Pengaturan Jam Kerja (Admin) --}}
        <x-modal name="modal-jam-kerja" title="Pengaturan Jam Kerja" subtitle="Berlaku untuk seluruh anggota PKL." maxWidth="md">
            <form action="{{ route('presensi.pengaturan') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="jam_masuk" class="block text-xs font-semibold text-nexora-text mb-1">Jam Masuk (WIB)</label>
                        <input type="time" id="jam_masuk" name="jam_masuk" value="{{ $jamMasuk }}" required class="nx-input">
                    </div>
                    <div>
                        <label for="jam_pulang" class="block text-xs font-semibold text-nexora-text mb-1">Jam Pulang (WIB)</label>
                        <input type="time" id="jam_pulang" name="jam_pulang" value="{{ $jamPulang }}" required class="nx-input">
                    </div>
                </div>
                <div>
                    <label for="toleransi_terlambat" class="block text-xs font-semibold text-nexora-text mb-1">Toleransi Keterlambatan (menit)</label>
                    <input type="number" id="toleransi_terlambat" name="toleransi_terlambat" min="0" max="180" value="{{ $toleransi }}" required class="nx-input">
                </div>
                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button type="button" @click="$dispatch('close-modal', 'modal-jam-kerja')" class="nx-btn-secondary py-2">Batal</button>
                    <button type="submit" class="nx-btn-primary py-2">
                        <x-icon name="save" class="w-4 h-4" />
                        <span>Simpan</span>
                    </button>
                </div>
            </form>
        </x-modal>
    @endif
@endsection
