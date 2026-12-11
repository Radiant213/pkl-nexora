@extends('layouts.app')

@section('title', 'Edit Presensi')
@section('page-title', 'Edit Data Presensi')

@section('content')
    <div class="max-w-xl mx-auto">
        <a href="{{ route('presensi.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-nexora-primary hover:text-nexora-primary-hover mb-3">
            <x-icon name="arrow-left" class="w-3.5 h-3.5" />
            <span>Kembali ke Presensi</span>
        </a>

        <div class="nx-card p-6">
            <h2 class="text-base font-bold text-nexora-text">Ubah Data Presensi</h2>
            <p class="text-xs text-nexora-muted mt-0.5 mb-5">
                {{ $presence->tanggal->translatedFormat('l, d F Y') }} — {{ $presence->user->name }}
            </p>

            <form action="{{ route('presensi.update', $presence) }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <span class="block text-xs font-semibold text-nexora-text mb-1.5">Status Kehadiran</span>
                    @php
                        $statusOptions = [];
                        foreach ($daftarStatus as $opsi) {
                            $statusOptions[$opsi->value] = $opsi->value;
                        }
                    @endphp
                    <x-custom-radio
                        name="status"
                        :options="$statusOptions"
                        :selected="old('status', $presence->status->value)"
                        :required="true"
                        size="sm"
                    />
                    @error('status')
                        <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                    @enderror
                </div>

                @if (auth()->user()->isAdmin())
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="jam_masuk" class="block text-xs font-semibold text-nexora-text mb-1">Jam Masuk (WIB)</label>
                            <input type="time" id="jam_masuk" name="jam_masuk"
                                   value="{{ old('jam_masuk', $presence->jamMasukSingkat()) }}"
                                   class="nx-input @error('jam_masuk') border-[#9A3B48] dark:border-[#F09EA9] @enderror">
                            @error('jam_masuk')
                                <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="jam_pulang" class="block text-xs font-semibold text-nexora-text mb-1">Jam Pulang (WIB)</label>
                            <input type="time" id="jam_pulang" name="jam_pulang"
                                   value="{{ old('jam_pulang', $presence->jamPulangSingkat()) }}"
                                   class="nx-input @error('jam_pulang') border-[#9A3B48] dark:border-[#F09EA9] @enderror">
                            @error('jam_pulang')
                                <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <p class="col-span-2 text-xs text-nexora-muted">Kosongkan jam masuk/pulang untuk status Izin, Sakit, atau Tanpa Keterangan.</p>
                    </div>
                @endif

                <div>
                    <label for="keterangan" class="block text-xs font-semibold text-nexora-text mb-1">Keterangan</label>
                    <textarea id="keterangan" name="keterangan" rows="3"
                              placeholder="Wajib diisi untuk status Izin atau Sakit..."
                              class="nx-input @error('keterangan') border-[#9A3B48] dark:border-[#F09EA9] @enderror">{{ old('keterangan', $presence->keterangan) }}</textarea>
                    @error('keterangan')
                        <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
                    @enderror
                </div>

                @if ($presence->foto_masuk || $presence->foto_pulang)
                    <div class="grid grid-cols-2 gap-3 pt-1">
                        @if ($presence->foto_masuk)
                            <div>
                                <div class="text-xs font-semibold text-nexora-muted mb-1">Foto Check-in</div>
                                <img src="{{ $presence->fotoMasukUrl() }}" alt="Foto Check-in" class="rounded-xl border border-nexora-border max-h-36 object-cover">
                            </div>
                        @endif
                        @if ($presence->foto_pulang)
                            <div>
                                <div class="text-xs font-semibold text-nexora-muted mb-1">Foto Check-out</div>
                                <img src="{{ $presence->fotoPulangUrl() }}" alt="Foto Check-out" class="rounded-xl border border-nexora-border max-h-36 object-cover">
                            </div>
                        @endif
                    </div>
                @endif

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <a href="{{ route('presensi.index') }}" class="nx-btn-secondary">Batal</a>
                    <button type="submit" class="nx-btn-primary">
                        <x-icon name="save" class="w-4 h-4" />
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
