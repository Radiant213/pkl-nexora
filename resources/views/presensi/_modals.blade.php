{{-- Modal Check-in & Check-out Fleksibel dengan Kamera Depan + Upload File --}}
<x-modal name="modal-checkin" title="Konfirmasi Check-in" subtitle="Ambil foto kamera depan, upload file, atau langsung konfirmasi." maxWidth="md">
    <form action="{{ route('presensi.check-in') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
        @csrf

        <x-photo-capture
            name="foto_masuk"
            facing-mode="user"
            label="Foto Selfie Check-in (Opsional)"
            hint="Opsional · Kamera depan atau upload file, otomatis dikompresi"
            :has-error="$errors->has('foto_masuk')"
        />

        @error('foto_masuk')
            <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9]">{{ $message }}</p>
        @enderror

        <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-nexora-border">
            <button type="button" @click="$dispatch('close-modal', 'modal-checkin')" class="nx-btn-secondary py-2">Batal</button>
            <button type="submit" class="nx-btn-primary py-2">
                <x-icon name="fingerprint" class="w-4 h-4" />
                <span>Konfirmasi Check-in</span>
            </button>
        </div>
    </form>
</x-modal>

<x-modal name="modal-checkout" title="Konfirmasi Check-out" subtitle="Check-out dibuka mulai pukul {{ $jamPulang }} WIB." maxWidth="md">
    <form action="{{ route('presensi.check-out') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
        @csrf

        <x-photo-capture
            name="foto_pulang"
            facing-mode="user"
            label="Foto Selfie Check-out (Opsional)"
            hint="Opsional · Kamera depan atau upload file, otomatis dikompresi"
            :has-error="$errors->has('foto_pulang')"
        />

        @error('foto_pulang')
            <p class="text-xs text-[#9A3B48] dark:text-[#F09EA9]">{{ $message }}</p>
        @enderror

        <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-nexora-border">
            <button type="button" @click="$dispatch('close-modal', 'modal-checkout')" class="nx-btn-secondary py-2">Batal</button>
            <button type="submit" class="nx-btn-success-soft py-2">
                <x-icon name="logout" class="w-4 h-4" />
                <span>Konfirmasi Check-out</span>
            </button>
        </div>
    </form>
</x-modal>
