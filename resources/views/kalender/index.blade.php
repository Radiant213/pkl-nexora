@extends('layouts.app')

@section('title', 'Kalender')
@section('page-title', 'Kalender Aktivitas PKL')

@section('content')
    <div x-data="{
        details: @js($dayDetails),
        selectedDate: null,
        activePhoto: null,
        get currentDetail() {
            return this.selectedDate ? (this.details[this.selectedDate] || null) : null;
        },
        openDay(dateKey) {
            const detail = this.details[dateKey];
            if (!detail) return;
            this.selectedDate = dateKey;
            this.activePhoto = null;
            this.$dispatch('open-modal', {
                name: 'modal-kalender-detail',
                title: detail.label,
                subtitle: detail.isHariKerja ? 'Hari Kerja PKL' : 'Akhir Pekan / Hari Libur'
            });
        }
    }">
        {{-- Header Navigasi Bulan & Filter Anggota --}}
        <div class="nx-card p-4 sm:p-5 mb-6">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('kalender.index', array_filter(['bulan' => $prevBulan, 'user_id' => $selectedUserId])) }}"
                       title="Bulan Sebelumnya"
                       class="nx-btn-secondary py-2 px-3 text-xs">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>
                    </a>

                    <h2 class="text-base sm:text-lg font-bold text-nexora-text min-w-[160px] text-center">
                        {{ $bulanAktif->translatedFormat('F Y') }}
                    </h2>

                    <a href="{{ route('kalender.index', array_filter(['bulan' => $nextBulan, 'user_id' => $selectedUserId])) }}"
                       title="Bulan Berikutnya"
                       class="nx-btn-secondary py-2 px-3 text-xs">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                    </a>

                    <a href="{{ route('kalender.index', array_filter(['bulan' => $hariIniBulan, 'user_id' => $selectedUserId])) }}"
                       class="nx-btn-outline-primary py-2 px-3.5 text-xs">
                        Hari Ini
                    </a>
                </div>

                <form method="GET" action="{{ route('kalender.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="bulan" value="{{ $bulanAktif->format('Y-m') }}">
                    <div class="w-52">
                        <x-custom-select
                            name="user_id"
                            :options="$daftarAnggota->pluck('name', 'id')->all()"
                            :selected="$selectedUserId ?? ''"
                            placeholder="Semua Anggota (5)"
                            size="sm"
                        />
                    </div>
                    <button type="submit" class="nx-btn-primary py-2 px-3.5 text-xs">
                        <x-icon name="filter" class="w-3.5 h-3.5" />
                        <span>Terapkan</span>
                    </button>
                    @if ($selectedUserId)
                        <a href="{{ route('kalender.index', ['bulan' => $bulanAktif->format('Y-m')]) }}" class="nx-btn-secondary py-2 px-3 text-xs" title="Reset Filter">
                            <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                        </a>
                    @endif
                </form>
            </div>

            {{-- Legenda Indikator --}}
            <div class="flex flex-wrap items-center gap-3 pt-4 mt-4 border-t border-nexora-border/70 text-[11px] text-nexora-muted">
                <span class="font-semibold text-nexora-text">Indikator:</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#2F684A] dark:bg-[#8CD3AD]"></span> Hadir / Terlambat</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#355A82] dark:bg-[#97C1EB]"></span> Izin / Sakit</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-nexora-primary"></span> Logbook</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#8E5B1E] dark:bg-[#F2C382]"></span> Notes PKL</span>
                <span class="ml-auto hidden sm:inline">Klik tanggal untuk melihat detail aktivitas tim</span>
            </div>
        </div>

        {{-- Grid Kalender Bulanan --}}
        <div class="nx-card overflow-hidden">
            {{-- Header Hari (Senin - Minggu) --}}
            <div class="grid grid-cols-7 border-b border-nexora-border bg-nexora-surface-alt/90">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $idx => $namaHari)
                    <div class="py-2.5 text-center text-xs font-semibold uppercase tracking-wider {{ $idx >= 5 ? 'text-nexora-primary/80' : 'text-nexora-muted' }}">
                        {{ $namaHari }}
                    </div>
                @endforeach
            </div>

            {{-- Sel Tanggal --}}
            <div class="grid grid-cols-7 divide-x divide-y divide-nexora-border/70">
                @foreach ($days as $day)
                    <button
                        type="button"
                        @click="openDay(@js($day['date']))"
                        class="group relative min-h-[82px] sm:min-h-[112px] p-1.5 sm:p-2.5 text-left flex flex-col justify-between transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-nexora-primary {{ $day['isToday'] ? 'bg-nexora-tint/55 ring-1 ring-inset ring-nexora-primary/60' : ($day['isCurrentMonth'] ? 'bg-nexora-surface hover:bg-nexora-tint/25' : 'bg-nexora-surface-alt/45 opacity-55 hover:opacity-85') }}"
                    >
                        <div class="flex items-center justify-between gap-1 w-full">
                            <span class="inline-flex items-center justify-center w-6 h-6 sm:w-7 sm:h-7 rounded-full text-xs font-bold tabular-nums {{ $day['isToday'] ? 'bg-nexora-primary text-nexora-on-primary shadow-xs' : ($day['isCurrentMonth'] ? 'text-nexora-text group-hover:bg-nexora-tint' : 'text-nexora-muted') }}">
                                {{ $day['dayNumber'] }}
                            </span>

                            @if ($day['isToday'])
                                <span class="hidden md:inline-block text-[10px] font-bold text-nexora-primary">Hari Ini</span>
                            @endif
                        </div>

                        {{-- Indikator Ringkas --}}
                        <div class="space-y-1 w-full mt-1.5">
                            @if ($day['hadirCount'] > 0)
                                <div class="hidden sm:flex items-center justify-between gap-1 rounded-md px-1.5 py-0.5 text-[10px] font-semibold bg-[#E4EFE8] text-[#2F684A] dark:bg-[#1B3328] dark:text-[#8CD3AD]">
                                    <span class="truncate">Hadir</span>
                                    <span class="tabular-nums">{{ $day['hadirCount'] }}</span>
                                </div>
                            @endif

                            @if ($day['izinSakitCount'] > 0)
                                <div class="hidden sm:flex items-center justify-between gap-1 rounded-md px-1.5 py-0.5 text-[10px] font-semibold bg-[#E6EEF8] text-[#355A82] dark:bg-[#1E2B3B] dark:text-[#97C1EB]">
                                    <span class="truncate">Izin/Sakit</span>
                                    <span class="tabular-nums">{{ $day['izinSakitCount'] }}</span>
                                </div>
                            @endif

                            @if ($day['logbookCount'] > 0)
                                <div class="hidden sm:flex items-center justify-between gap-1 rounded-md px-1.5 py-0.5 text-[10px] font-semibold bg-nexora-tint text-nexora-primary">
                                    <span class="truncate">Logbook</span>
                                    <span class="tabular-nums">{{ $day['logbookCount'] }}</span>
                                </div>
                            @endif

                            @if ($day['noteCount'] > 0)
                                <div class="hidden sm:flex items-center justify-between gap-1 rounded-md px-1.5 py-0.5 text-[10px] font-semibold bg-[#FBF0DA] text-[#8E5B1E] dark:bg-[#382918] dark:text-[#F2C382]">
                                    <span class="truncate">Notes</span>
                                    <span class="tabular-nums">{{ $day['noteCount'] }}</span>
                                </div>
                            @endif

                            {{-- Mobile Compact Dots --}}
                            <div class="flex sm:hidden flex-wrap items-center gap-1 pt-0.5">
                                @if ($day['hadirCount'] > 0)
                                    <span class="w-2 h-2 rounded-full bg-[#2F684A] dark:bg-[#8CD3AD]" title="Hadir"></span>
                                @endif
                                @if ($day['izinSakitCount'] > 0)
                                    <span class="w-2 h-2 rounded-full bg-[#355A82] dark:bg-[#97C1EB]" title="Izin/Sakit"></span>
                                @endif
                                @if ($day['logbookCount'] > 0)
                                    <span class="w-2 h-2 rounded-full bg-nexora-primary" title="Logbook"></span>
                                @endif
                                @if ($day['noteCount'] > 0)
                                    <span class="w-2 h-2 rounded-full bg-[#8E5B1E] dark:bg-[#F2C382]" title="Notes"></span>
                                @endif
                            </div>
                        </div>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Modal Detail Aktivitas Tanggal --}}
        <x-modal name="modal-kalender-detail" title="Detail Aktivitas Harian" maxWidth="3xl">
            <template x-if="currentDetail">
                <div class="space-y-5 max-h-[75vh] overflow-y-auto pr-1">
                    {{-- Inline Photo Lightbox inside Detail Modal --}}
                    <div x-show="activePhoto !== null" x-cloak class="rounded-2xl border border-nexora-border bg-nexora-surface-alt p-3 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-nexora-text" x-text="activePhoto ? activePhoto.caption : ''"></span>
                            <button type="button" @click="activePhoto = null" class="nx-btn-secondary py-1 px-2.5 text-xs">
                                Tutup Foto
                            </button>
                        </div>
                        <img :src="activePhoto ? activePhoto.url : ''" alt="Preview Foto" class="max-h-80 mx-auto rounded-xl object-contain">
                    </div>

                    {{-- 1. Ringkasan Presensi Anggota --}}
                    <div>
                        <div class="flex items-center gap-2 mb-2.5">
                            <x-icon name="fingerprint" class="w-4 h-4 text-nexora-primary" />
                            <h4 class="text-xs font-bold uppercase tracking-wider text-nexora-muted">Presensi Anggota</h4>
                        </div>

                        <div class="divide-y divide-nexora-border/70 rounded-xl border border-nexora-border bg-nexora-surface overflow-hidden">
                            <template x-for="item in currentDetail.presences" :key="item.name">
                                <div class="px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-7 h-7 rounded-full bg-nexora-tint text-nexora-primary font-bold text-[11px] flex items-center justify-center overflow-hidden shrink-0">
                                            <template x-if="item.avatar">
                                                <img :src="item.avatar" :alt="item.name" referrerpolicy="no-referrer" class="w-full h-full object-cover">
                                            </template>
                                            <template x-if="!item.avatar">
                                                <span x-text="item.inisial"></span>
                                            </template>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="text-xs font-semibold text-nexora-text truncate" x-text="item.name"></div>
                                            <div class="text-[11px] text-nexora-muted" x-show="item.jamMasuk || item.keterangan">
                                                <span x-show="item.jamMasuk" x-text="(item.jamMasuk || '') + (item.jamPulang ? ' – ' + item.jamPulang + ' WIB' : ' WIB')"></span>
                                                <span x-show="item.jamMasuk && item.keterangan"> · </span>
                                                <span x-show="item.keterangan" x-text="item.keterangan"></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            x-show="item.fotoMasukUrl"
                                            @click="activePhoto = { url: item.fotoMasukUrl, caption: 'Foto Masuk — ' + item.name }"
                                            class="inline-flex items-center gap-1 rounded-lg border border-nexora-primary/30 bg-nexora-tint/60 px-2 py-1 text-[11px] font-medium text-nexora-primary hover:bg-nexora-primary hover:text-nexora-on-primary transition-colors cursor-pointer"
                                        >
                                            <x-icon name="image" class="w-3 h-3" />
                                            <span>Masuk</span>
                                        </button>
                                        <button
                                            type="button"
                                            x-show="item.fotoPulangUrl"
                                            @click="activePhoto = { url: item.fotoPulangUrl, caption: 'Foto Pulang — ' + item.name }"
                                            class="inline-flex items-center gap-1 rounded-lg border border-[#CFE3D6] dark:border-[#2C5340] bg-[#E4EFE8] dark:bg-[#1B3328] px-2 py-1 text-[11px] font-medium text-[#2F684A] dark:text-[#8CD3AD] cursor-pointer"
                                        >
                                            <x-icon name="image" class="w-3 h-3" />
                                            <span>Pulang</span>
                                        </button>
                                        <span class="badge-status text-[11px]" :class="item.badgeClass" x-text="item.status"></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- 2. Daftar Logbook Kegiatan --}}
                    <div>
                        <div class="flex items-center gap-2 mb-2.5">
                            <x-icon name="book-open" class="w-4 h-4 text-nexora-primary" />
                            <h4 class="text-xs font-bold uppercase tracking-wider text-nexora-muted">Logbook Kegiatan</h4>
                        </div>

                        <div x-show="currentDetail.logbooks.length === 0" class="rounded-xl border border-nexora-border bg-nexora-surface-alt/50 py-4 px-3 text-center text-xs text-nexora-muted">
                            Belum ada logbook pada tanggal ini.
                        </div>

                        <div x-show="currentDetail.logbooks.length > 0" class="space-y-2">
                            <template x-for="(lb, i) in currentDetail.logbooks" :key="i">
                                <div class="rounded-xl border border-nexora-border bg-nexora-surface p-3.5 space-y-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="text-xs font-bold text-nexora-text" x-text="lb.judul"></div>
                                        <span class="badge-status text-[11px]" :class="lb.badgeClass" x-text="lb.status"></span>
                                    </div>
                                    <p class="text-xs text-nexora-muted whitespace-pre-line" x-text="lb.deskripsi"></p>
                                    <div class="flex items-center justify-between gap-2 pt-1">
                                        <span class="text-[11px] font-medium text-nexora-primary" x-text="lb.userName"></span>
                                        <button
                                            type="button"
                                            x-show="lb.fotoUrl"
                                            @click="activePhoto = { url: lb.fotoUrl, caption: 'Dokumentasi: ' + lb.judul }"
                                            class="inline-flex items-center gap-1 rounded-lg border border-nexora-border px-2 py-1 text-[11px] font-medium text-nexora-text hover:bg-nexora-tint/60 transition-colors cursor-pointer"
                                        >
                                            <x-icon name="image" class="w-3 h-3" />
                                            <span>Lihat Foto</span>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- 3. Daftar Notes PKL --}}
                    <div>
                        <div class="flex items-center gap-2 mb-2.5">
                            <x-icon name="sticky-note" class="w-4 h-4 text-nexora-primary" />
                            <h4 class="text-xs font-bold uppercase tracking-wider text-nexora-muted">Notes PKL</h4>
                        </div>

                        <div x-show="currentDetail.notes.length === 0" class="rounded-xl border border-nexora-border bg-nexora-surface-alt/50 py-4 px-3 text-center text-xs text-nexora-muted">
                            Tidak ada catatan dibuat pada tanggal ini.
                        </div>

                        <div x-show="currentDetail.notes.length > 0" class="space-y-2">
                            <template x-for="(nt, i) in currentDetail.notes" :key="i">
                                <div class="rounded-xl border p-3.5 space-y-1.5 transition-colors" :class="nt.isPrivate ? 'border-nexora-primary/35 bg-nexora-tint/25' : 'border-nexora-border bg-nexora-surface'">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="text-xs font-bold text-nexora-text" x-text="nt.judul"></div>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span x-show="nt.isPrivate" class="badge-status bg-nexora-tint text-nexora-primary border-nexora-primary/30 text-[10px]">
                                                <x-icon name="lock" class="w-3 h-3" />
                                                <span>Pribadi</span>
                                            </span>
                                            <span x-show="nt.isPinned" class="badge-status badge-soft-warning text-[10px]">Disematkan</span>
                                            <span x-show="nt.kategori" class="badge-status text-[10px]" :class="nt.kategoriBadgeClass" x-text="nt.kategori"></span>
                                        </div>
                                    </div>
                                    <p class="text-xs text-nexora-muted whitespace-pre-line" x-text="nt.isi"></p>
                                    <div class="flex items-center justify-between gap-2 pt-1">
                                        <span class="text-[11px] text-nexora-muted" x-text="nt.userName + ' · ' + nt.waktu"></span>
                                        <button
                                            type="button"
                                            x-show="nt.fotoUrl"
                                            @click="activePhoto = { url: nt.fotoUrl, caption: 'Lampiran Note: ' + nt.judul }"
                                            class="inline-flex items-center gap-1 rounded-lg border border-nexora-border px-2 py-1 text-[11px] font-medium text-nexora-text hover:bg-nexora-tint/60 transition-colors cursor-pointer"
                                        >
                                            <x-icon name="image" class="w-3 h-3" />
                                            <span>Lihat Foto</span>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </x-modal>
    </div>
@endsection
