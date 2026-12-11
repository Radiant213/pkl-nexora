@php
    $note = $note ?? null;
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

<div class="space-y-4">
    <div>
        <label for="judul" class="block text-xs font-semibold text-nexora-text mb-1">Judul Catatan</label>
        <input
            type="text"
            id="judul"
            name="judul"
            maxlength="255"
            value="{{ old('judul', $note?->judul) }}"
            placeholder="Contoh: Arahan Pembimbing Pekan 1"
            required
            class="nx-input @error('judul') border-[#9A3B48] dark:border-[#F09EA9] @enderror"
        >
        @error('judul')
            <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <span class="block text-xs font-semibold text-nexora-text mb-1.5">Kategori</span>
        @php
            $kategoriOptions = ['' => 'Tanpa Kategori'];
            foreach ($daftarKategori as $kat) {
                $kategoriOptions[$kat] = $kat;
            }
        @endphp
        <x-custom-radio
            name="kategori"
            :options="$kategoriOptions"
            :selected="old('kategori', $note?->kategori ?? '')"
            size="sm"
        />
        @error('kategori')
            <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="isi" class="block text-xs font-semibold text-nexora-text mb-1">Isi Catatan</label>
        <textarea
            id="isi"
            name="isi"
            rows="6"
            placeholder="Tuliskan catatan, tugas, atau info penting untuk tim PKL..."
            required
            class="nx-input @error('isi') border-[#9A3B48] dark:border-[#F09EA9] @enderror"
        >{{ old('isi', $note?->isi) }}</textarea>
        @error('isi')
            <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <x-photo-capture
            name="foto"
            facing-mode="environment"
            label="Foto Lampiran (Opsional)"
            hint="Opsional · Kamera atau upload file, otomatis dikompresi sebelum upload"
            :existing-url="$note?->fotoUrl()"
            remove-name="hapus_foto"
            :has-error="$errors->has('foto')"
        />
        @error('foto')
            <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9] mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div class="pt-1">
        <x-custom-toggle
            name="is_pinned"
            label="Sematkan catatan ini di paling atas"
            description="Catatan yang disematkan selalu tampil di urutan teratas."
            :checked="old('is_pinned', $note?->is_pinned ?? false)"
        />
    </div>
</div>
