@php
    $logbook = $logbook ?? null;
@endphp

@if ($errors->any())
    <div class="rounded-xl border border-[#ECC9CE] dark:border-[#5D333C] bg-[#FFF5F6] dark:bg-[#2E1A1F] p-3.5 text-xs text-[#9A3B48] dark:text-[#F09EA9]">
        <div class="font-semibold mb-1">Periksa kembali isian form berikut:</div>
        <ul class="list-disc pl-4 space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
    <div class="sm:col-span-5">
        <label for="tanggal" class="block text-xs font-semibold text-nexora-text mb-1">Tanggal Kegiatan</label>
        <input
            type="date"
            id="tanggal"
            name="tanggal"
            max="{{ today()->toDateString() }}"
            value="{{ old('tanggal', $logbook?->tanggal?->format('Y-m-d') ?? today()->toDateString()) }}"
            required
            class="nx-input @error('tanggal') border-[#9A3B48] dark:border-[#F09EA9] @enderror"
        >
        @error('tanggal')
            <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-7">
        <label class="block text-xs font-semibold text-nexora-muted mb-1">Nama Anggota</label>
        <input type="text" value="{{ $anggota?->name ?? auth()->user()->name }}" readonly class="nx-input bg-nexora-surface-alt cursor-not-allowed">
    </div>

    <div class="sm:col-span-12">
        <span class="block text-xs font-semibold text-nexora-text mb-1.5">Bidang Penempatan</span>
        <div class="inline-flex items-center gap-2 rounded-xl border border-nexora-primary/30 bg-nexora-tint/60 px-3.5 py-2 text-xs font-semibold text-nexora-primary">
            <x-icon name="building" class="w-4 h-4 shrink-0" />
            <span>Bidang Aplikasi Informatika (APTIKA)</span>
        </div>
    </div>

    <div class="sm:col-span-12">
        <label for="judul_kegiatan" class="block text-xs font-semibold text-nexora-text mb-1">Judul Kegiatan</label>
        <input
            type="text"
            id="judul_kegiatan"
            name="judul_kegiatan"
            maxlength="255"
            value="{{ old('judul_kegiatan', $logbook?->judul_kegiatan) }}"
            placeholder="Contoh: Pengembangan fitur presensi harian"
            required
            class="nx-input @error('judul_kegiatan') border-[#9A3B48] dark:border-[#F09EA9] @enderror"
        >
        @error('judul_kegiatan')
            <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-12">
        <label for="deskripsi_kegiatan" class="block text-xs font-semibold text-nexora-text mb-1">Deskripsi Kegiatan</label>
        <textarea
            id="deskripsi_kegiatan"
            name="deskripsi_kegiatan"
            rows="5"
            placeholder="Jelaskan rincian kegiatan yang dikerjakan..."
            required
            class="nx-input @error('deskripsi_kegiatan') border-[#9A3B48] dark:border-[#F09EA9] @enderror"
        >{{ old('deskripsi_kegiatan', $logbook?->deskripsi_kegiatan) }}</textarea>
        @error('deskripsi_kegiatan')
            <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-12">
        <x-photo-capture
            name="foto"
            facing-mode="environment"
            label="Foto Dokumentasi Kegiatan (Opsional)"
            hint="Opsional · Kamera belakang atau upload file, otomatis dikompresi di browser"
            :existing-url="$logbook?->fotoUrl()"
            remove-name="hapus_foto"
            :has-error="$errors->has('foto')"
        />
        @error('foto')
            <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-12">
        <span class="block text-xs font-semibold text-nexora-text mb-1.5">Status Kegiatan</span>
        <x-custom-radio
            name="status"
            :options="['Selesai' => 'Selesai', 'Proses' => 'Proses']"
            :selected="old('status', $logbook?->status ?? 'Selesai')"
            columns="2"
            :required="true"
        />
        @error('status')
            <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
        @enderror
    </div>
</div>
