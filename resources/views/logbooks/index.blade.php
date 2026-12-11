@extends('layouts.app')

@section('title', 'Logbook')
@section('page-title', 'Logbook Kegiatan Bersama')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h2 class="text-lg font-bold text-nexora-text">Daftar Kegiatan Logbook PKL</h2>
            <p class="text-xs text-nexora-muted mt-0.5">Transparan untuk seluruh anggota · Edit &amp; hapus oleh pemilik atau admin</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('logbooks.cetak', request()->query()) }}" target="_blank" class="nx-btn-secondary py-2 px-3.5 text-xs">
                <x-icon name="printer" class="w-4 h-4" />
                <span>Cetak</span>
            </a>
            <a href="{{ route('logbooks.create') }}" class="nx-btn-primary py-2 px-3.5 text-xs">
                <x-icon name="plus" class="w-4 h-4" />
                <span>Tambah Kegiatan</span>
            </a>
        </div>
    </div>

    {{-- Pencarian & Filter --}}
    <div class="nx-card p-4 sm:p-5 mb-6">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-3 border-b border-nexora-border/70">
            <span class="text-xs font-semibold text-nexora-muted">Filter &amp; Pencarian Logbook</span>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-nexora-primary/30 bg-nexora-tint/60 px-3 py-1 text-xs font-semibold text-nexora-primary">
                <x-icon name="building" class="w-3.5 h-3.5 shrink-0" />
                <span>Bidang Aplikasi Informatika (APTIKA)</span>
            </span>
        </div>

        <form method="GET" action="{{ route('logbooks.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-4">
                <label class="block text-xs font-medium text-nexora-muted mb-1">Cari Kegiatan</label>
                <div class="relative">
                    <x-icon name="search" class="w-3.5 h-3.5 text-nexora-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input type="text" name="search" value="{{ $filter['search'] ?? '' }}" placeholder="Kata kunci..." class="nx-input-sm pl-8.5">
                </div>
            </div>

            <div class="lg:col-span-3">
                <label class="block text-xs font-medium text-nexora-muted mb-1">Anggota</label>
                <x-custom-select
                    name="user_id"
                    :options="$daftarAnggota->pluck('name', 'id')->all()"
                    :selected="$filter['user_id'] ?? ''"
                    placeholder="Semua Anggota"
                    size="sm"
                />
            </div>

            <div class="lg:col-span-2">
                <label class="block text-xs font-medium text-nexora-muted mb-1">Tanggal</label>
                <input type="date" name="tanggal" value="{{ $filter['tanggal'] ?? '' }}" class="nx-input-sm">
            </div>

            <div class="lg:col-span-3">
                <label class="block text-xs font-medium text-nexora-muted mb-1">Periode</label>
                <div class="flex items-center gap-1.5">
                    <div class="flex-1 min-w-0">
                        <x-custom-select
                            name="periode"
                            :options="$daftarPeriode"
                            :selected="$filter['periode'] ?? ''"
                            placeholder="Semua Periode"
                            size="sm"
                        />
                    </div>
                    <button type="submit" title="Filter" class="nx-btn-primary py-2 px-3 text-xs shrink-0">
                        <x-icon name="filter" class="w-3.5 h-3.5" />
                    </button>
                    <a href="{{ route('logbooks.index') }}" title="Reset" class="nx-btn-secondary py-2 px-3 text-xs shrink-0">
                        <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                    </a>
                </div>
            </div>
        </form>
    </div>

    {{-- Tabel Logbook --}}
    <div class="nx-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="nx-table">
                <thead>
                    <tr>
                        <th class="text-center w-12">No</th>
                        <th class="w-36">Tanggal</th>
                        <th class="w-44">Nama Anggota</th>
                        <th>Judul &amp; Deskripsi Kegiatan</th>
                        <th class="text-center w-20">Foto</th>
                        <th class="text-center w-28">Status</th>
                        <th class="text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logbooks as $logbook)
                        <tr>
                            <td class="text-center text-xs tabular-nums text-nexora-muted">{{ $logbooks->firstItem() + $loop->index }}</td>
                            <td class="text-xs whitespace-nowrap">{{ $logbook->tanggal->translatedFormat('d F Y') }}</td>
                            <td>
                                @if ($logbook->user)
                                    <div class="font-semibold text-sm">{{ $logbook->user->name }}</div>
                                @else
                                    <span class="badge-status badge-soft-secondary">Data lama</span>
                                @endif
                            </td>
                            <td>
                                <div class="font-semibold text-nexora-text">{{ $logbook->judul_kegiatan }}</div>
                                <div class="text-xs text-nexora-muted mt-0.5 whitespace-pre-line">{{ $logbook->deskripsi_kegiatan }}</div>
                            </td>
                            <td class="text-center">
                                @if ($logbook->foto)
                                    <button
                                        type="button"
                                        title="Lihat Foto Dokumentasi"
                                        @click="$dispatch('open-modal', {
                                            name: 'modal-lightbox-logbook',
                                            url: @js($logbook->fotoUrl()),
                                            title: @js($logbook->judul_kegiatan),
                                            subtitle: @js(($logbook->user?->name ?? 'Anggota') . ' · ' . $logbook->tanggal->translatedFormat('d F Y'))
                                        })"
                                        class="w-10 h-10 rounded-lg overflow-hidden border border-nexora-border ring-1 ring-nexora-primary/20 hover:ring-2 hover:ring-nexora-primary transition-all cursor-pointer inline-block"
                                    >
                                        <img src="{{ $logbook->fotoUrl() }}" alt="Foto {{ $logbook->judul_kegiatan }}" class="w-full h-full object-cover">
                                    </button>
                                @else
                                    <span class="text-xs text-nexora-muted">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge-status {{ $logbook->status === 'Selesai' ? 'badge-selesai' : 'badge-proses' }}">
                                    {{ $logbook->status }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if (auth()->user()->can('update', $logbook) || auth()->user()->can('delete', $logbook))
                                    <div class="inline-flex items-center gap-1.5">
                                        @can('update', $logbook)
                                            <a href="{{ route('logbooks.edit', $logbook) }}" title="Edit" class="rounded-lg border border-nexora-border p-1.5 text-nexora-muted hover:text-nexora-primary hover:bg-nexora-tint/60 transition-colors">
                                                <x-icon name="pencil" class="w-3.5 h-3.5" />
                                            </a>
                                        @endcan
                                        @can('delete', $logbook)
                                            <button
                                                type="button"
                                                title="Hapus"
                                                @click="$dispatch('open-modal', {
                                                    name: 'modal-confirm-delete',
                                                    action: @js(route('logbooks.destroy', $logbook)),
                                                    message: @js('Yakin ingin menghapus kegiatan "' . $logbook->judul_kegiatan . '"?')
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
                            <td colspan="7" class="py-12 px-4 text-center text-nexora-muted">
                                <x-icon name="book-open" class="w-8 h-8 mx-auto mb-2 opacity-50" />
                                <div class="text-sm font-semibold text-nexora-text mb-0.5">Belum ada data logbook</div>
                                <div class="text-xs">
                                    {{ request()->query() ? 'Tidak ada kegiatan yang sesuai dengan filter.' : 'Mulai tambahkan catatan kegiatan PKL harian.' }}
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logbooks->hasPages())
            <div class="px-5 py-4 border-t border-nexora-border">
                {{ $logbooks->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Lightbox Foto Logbook --}}
    <x-modal name="modal-lightbox-logbook" title="Foto Dokumentasi Kegiatan" maxWidth="2xl">
        <div class="rounded-xl border border-nexora-border bg-nexora-surface-alt p-2 flex items-center justify-center">
            <img :src="payload.url || ''" alt="Foto Dokumentasi" class="max-h-[70vh] w-auto rounded-lg object-contain">
        </div>
    </x-modal>
@endsection
