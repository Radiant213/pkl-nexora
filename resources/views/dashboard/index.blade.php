@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
    {{-- Greeting & Quick Action Banner --}}
    <div class="nx-card overflow-hidden mb-6 bg-linear-to-br from-nexora-surface via-nexora-surface to-nexora-tint/70">
        <div class="p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="inline-flex items-center gap-1.5 text-xs font-medium text-nexora-primary">
                    <x-icon name="calendar" class="w-3.5 h-3.5" />
                    <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                </div>
                <h2 class="text-xl sm:text-2xl font-bold text-nexora-text">Halo, {{ $user->name }}!</h2>
                <div class="inline-flex items-center gap-1.5 text-xs sm:text-sm text-nexora-muted">
                    <x-icon name="building" class="w-4 h-4 text-nexora-primary shrink-0" />
                    <span>{{ $bidang->nama_bidang }} — Diskominfo Kabupaten Banyumas</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if (! $presensiHariIni)
                    <button type="button" @click="$dispatch('open-modal', 'modal-checkin')" class="nx-btn-primary">
                        <x-icon name="fingerprint" class="w-4 h-4" />
                        <span>Check-in Hari Ini</span>
                    </button>
                @elseif ($presensiHariIni->jam_masuk && ! $presensiHariIni->sudahCheckOut())
                    <button type="button" @click="$dispatch('open-modal', 'modal-checkout')" class="nx-btn-success-soft">
                        <x-icon name="logout" class="w-4 h-4" />
                        <span>Check-out ({{ $presensiHariIni->jamMasukSingkat() }} WIB)</span>
                    </button>
                @else
                    <span class="badge-status {{ $presensiHariIni->status->badgeClass() }} px-3.5 py-2 text-xs">
                        <x-icon name="check-circle" class="w-4 h-4" />
                        <span>
                            Presensi hari ini: {{ $presensiHariIni->status->value }}
                            @if ($presensiHariIni->jamMasukSingkat())
                                ({{ $presensiHariIni->jamMasukSingkat() }}–{{ $presensiHariIni->jamPulangSingkat() ?? '...' }})
                            @endif
                        </span>
                    </span>
                @endif
            </div>
        </div>
    </div>

    {{-- 4 Summary Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="nx-card p-4 sm:p-5 flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-nexora-tint text-nexora-primary flex items-center justify-center shrink-0">
                <x-icon name="users" class="w-5 h-5" />
            </div>
            <div>
                <div class="text-xs font-medium text-nexora-muted">Total Anggota</div>
                <div class="text-2xl font-bold text-nexora-text tabular-nums">{{ $stats['total_anggota'] }}</div>
            </div>
        </div>

        <div class="nx-card p-4 sm:p-5 flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-[#E4EFE8] dark:bg-[#1B3328] text-[#2F684A] dark:text-[#8CD3AD] flex items-center justify-center shrink-0">
                <x-icon name="check-circle" class="w-5 h-5" />
            </div>
            <div>
                <div class="text-xs font-medium text-nexora-muted">Sudah Presensi</div>
                <div class="text-2xl font-bold text-nexora-text tabular-nums">{{ $stats['sudah_presensi'] }}</div>
            </div>
        </div>

        <div class="nx-card p-4 sm:p-5 flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-[#FBF0DA] dark:bg-[#382918] text-[#8E5B1E] dark:text-[#F2C382] flex items-center justify-center shrink-0">
                <x-icon name="hourglass" class="w-5 h-5" />
            </div>
            <div>
                <div class="text-xs font-medium text-nexora-muted">Belum Presensi</div>
                <div class="text-2xl font-bold text-nexora-text tabular-nums">{{ $stats['belum_presensi'] }}</div>
            </div>
        </div>

        <div class="nx-card p-4 sm:p-5 flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-[#E6EEF8] dark:bg-[#1E2B3B] text-[#355A82] dark:text-[#97C1EB] flex items-center justify-center shrink-0">
                <x-icon name="book-open" class="w-5 h-5" />
            </div>
            <div>
                <div class="text-xs font-medium text-nexora-muted">Logbook Bulan Ini</div>
                <div class="text-2xl font-bold text-nexora-text tabular-nums">{{ $stats['logbook_bulan_ini'] }}</div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Presensi Hari Ini --}}
        <div class="lg:col-span-7">
            <div class="nx-card h-full overflow-hidden flex flex-col">
                <div class="nx-card-header">
                    <div class="flex items-center gap-2">
                        <x-icon name="fingerprint" class="w-4.5 h-4.5 text-nexora-primary" />
                        <h2 class="text-sm font-bold text-nexora-text">Presensi Hari Ini</h2>
                    </div>
                    <a href="{{ route('presensi.index') }}" class="nx-btn-secondary py-1.5 px-3 text-xs">Lihat Semua</a>
                </div>

                <div class="overflow-x-auto flex-1">
                    <table class="nx-table">
                        <thead>
                            <tr>
                                <th>Nama Anggota</th>
                                <th>Bidang</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Masuk</th>
                                <th class="text-center">Pulang</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($anggotaHariIni as $item)
                                @php
                                    $p = $item->presensiHariIni;
                                @endphp
                                <tr>
                                    <td class="font-semibold">{{ $item->name }}</td>
                                    <td class="text-xs text-nexora-muted">{{ $item->bidangPenempatan()->nama_bidang }}</td>
                                    <td class="text-center">
                                        @if ($p)
                                            <span class="badge-status {{ $p->status->badgeClass() }}">{{ $p->status->value }}</span>
                                        @else
                                            <span class="badge-status badge-soft-secondary">Belum</span>
                                        @endif
                                    </td>
                                    <td class="text-center text-xs tabular-nums text-nexora-muted">{{ $p?->jamMasukSingkat() ?? '—' }}</td>
                                    <td class="text-center text-xs tabular-nums text-nexora-muted">{{ $p?->jamPulangSingkat() ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-10 text-center text-sm text-nexora-muted">Belum ada anggota terdaftar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Aktivitas Logbook Terbaru --}}
        <div class="lg:col-span-5">
            <div class="nx-card h-full overflow-hidden flex flex-col">
                <div class="nx-card-header">
                    <div class="flex items-center gap-2">
                        <x-icon name="book-open" class="w-4.5 h-4.5 text-nexora-primary" />
                        <h2 class="text-sm font-bold text-nexora-text">Aktivitas Logbook Terbaru</h2>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('logbooks.create') }}" class="nx-btn-primary py-1.5 px-3 text-xs">
                            <x-icon name="plus" class="w-3.5 h-3.5" />
                            <span>Tambah</span>
                        </a>
                        <a href="{{ route('logbooks.index') }}" class="nx-btn-secondary py-1.5 px-3 text-xs">Semua</a>
                    </div>
                </div>

                <div class="divide-y divide-nexora-border/70 flex-1">
                    @forelse ($logbookTerbaru as $item)
                        <div class="px-5 py-3.5 flex items-start justify-between gap-3 hover:bg-nexora-tint/25 transition-colors">
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-nexora-text truncate">{{ $item->judul_kegiatan }}</div>
                                <div class="text-xs text-nexora-muted mt-0.5">
                                    {{ $item->user?->name ?? 'Data lama' }} · {{ $item->tanggal->translatedFormat('d M Y') }}
                                </div>
                            </div>
                            <span class="badge-status shrink-0 {{ $item->status === 'Selesai' ? 'badge-selesai' : 'badge-proses' }}">
                                {{ $item->status }}
                            </span>
                        </div>
                    @empty
                        <div class="py-12 px-4 text-center text-nexora-muted">
                            <x-icon name="book-open" class="w-8 h-8 mx-auto mb-2 opacity-50" />
                            <div class="text-sm">Belum ada kegiatan logbook.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @include('presensi._modals')
@endsection
