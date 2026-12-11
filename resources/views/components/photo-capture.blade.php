@props([
    'name' => 'foto',
    'facingMode' => 'environment',
    'label' => 'Foto Dokumentasi',
    'hint' => 'Opsional · Otomatis dikompresi di browser (maks. 1280px)',
    'existingUrl' => null,
    'removeName' => null,
    'maxWidth' => 1280,
    'quality' => 0.75,
    'hasError' => false,
])

@php
    $inputId = 'photo-' . str_replace(['[', ']', '.'], '-', $name) . '-' . \Illuminate\Support\Str::random(4);
@endphp

<div
    x-data="{
        mode: 'upload',
        currentFacing: @js($facingMode),
        stream: null,
        cameraActive: false,
        cameraLoading: false,
        cameraError: '',
        hasMultipleCameras: false,
        compressing: false,
        previewUrl: null,
        sizeInfo: '',
        formatBytes(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return Math.round(bytes / 1024) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        },
        setMode(nextMode) {
            if (nextMode === 'upload') {
                this.stopStream();
                this.mode = 'upload';
                return;
            }
            this.mode = 'camera';
            this.cameraError = '';
            this.startCamera();
        },
        stopStream() {
            if (this.stream) {
                this.stream.getTracks().forEach(t => t.stop());
                this.stream = null;
            }
            if (this.$refs.video) {
                this.$refs.video.srcObject = null;
            }
            this.cameraActive = false;
            this.cameraLoading = false;
        },
        async startCamera() {
            this.stopStream();
            this.cameraError = '';

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.cameraError = 'Kamera tidak tersedia atau akses membutuhkan HTTPS/localhost. Silakan gunakan Upload File.';
                this.mode = 'upload';
                return;
            }

            this.cameraLoading = true;
            try {
                const mediaStream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: { ideal: this.currentFacing },
                        width: { ideal: 1280 },
                        height: { ideal: 720 },
                    },
                    audio: false,
                });

                this.stream = mediaStream;
                this.cameraActive = true;

                this.$nextTick(() => {
                    if (this.$refs.video) {
                        this.$refs.video.srcObject = mediaStream;
                    }
                });

                if (navigator.mediaDevices.enumerateDevices) {
                    const devices = await navigator.mediaDevices.enumerateDevices();
                    const videoInputs = devices.filter(d => d.kind === 'videoinput');
                    this.hasMultipleCameras = videoInputs.length > 1;
                }
            } catch (err) {
                this.stopStream();
                this.cameraError = 'Kamera tidak dapat diakses atau izin ditolak. Silakan gunakan Upload File.';
                this.mode = 'upload';
            } finally {
                this.cameraLoading = false;
            }
        },
        switchCamera() {
            this.currentFacing = this.currentFacing === 'user' ? 'environment' : 'user';
            this.startCamera();
        },
        async capturePhoto() {
            const video = this.$refs.video;
            if (!video || !video.videoWidth || !video.videoHeight) return;

            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            const ctx = canvas.getContext('2d');

            if (this.currentFacing === 'user') {
                ctx.translate(canvas.width, 0);
                ctx.scale(-1, 1);
            }
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            this.stopStream();
            this.compressing = true;
            this.sizeInfo = 'Mengompresi hasil foto...';

            try {
                const rawBlob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.92));
                if (!rawBlob) {
                    this.cameraError = 'Gagal mengambil gambar dari kamera. Silakan ulangi atau gunakan Upload File.';
                    this.mode = 'upload';
                    return;
                }

                const rawFile = new File([rawBlob], 'kamera-' + Date.now() + '.jpg', {
                    type: 'image/jpeg',
                    lastModified: Date.now(),
                });

                await this.applyCompressedFile(rawFile);
            } finally {
                this.compressing = false;
            }
        },
        async handleFileSelect(event) {
            const file = event.target.files && event.target.files[0];
            if (!file) {
                this.clearPreviewOnly();
                return;
            }
            if (!file.type || file.type.indexOf('image/') !== 0) {
                this.clearPreviewOnly();
                return;
            }
            await this.applyCompressedFile(file);
        },
        async applyCompressedFile(file) {
            this.compressing = true;
            const originalSize = file.size;
            this.sizeInfo = 'Mengompresi gambar...';

            try {
                const compressed = window.ImageCompressor
                    ? await window.ImageCompressor.compressImage(file, { maxWidth: @js((int) $maxWidth), quality: @js((float) $quality) })
                    : file;

                if (typeof DataTransfer !== 'undefined' && this.$refs.fileInput) {
                    const dt = new DataTransfer();
                    dt.items.add(compressed);
                    this.$refs.fileInput.files = dt.files;
                }

                this.clearPreviewOnly();
                this.previewUrl = URL.createObjectURL(compressed);
                const extLabel = compressed.type === 'image/webp' ? 'WebP' : 'JPEG';
                this.sizeInfo = originalSize !== compressed.size
                    ? this.formatBytes(originalSize) + ' \u2192 ' + this.formatBytes(compressed.size) + ' (' + extLabel + ')'
                    : this.formatBytes(compressed.size) + ' (' + extLabel + ')';
            } catch (e) {
                this.clearPreviewOnly();
                this.previewUrl = URL.createObjectURL(file);
                this.sizeInfo = this.formatBytes(file.size);
            } finally {
                this.compressing = false;
            }
        },
        clearPreviewOnly() {
            if (this.previewUrl) {
                URL.revokeObjectURL(this.previewUrl);
                this.previewUrl = null;
            }
        },
        clearPhoto() {
            this.clearPreviewOnly();
            this.sizeInfo = '';
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        },
        destroy() {
            this.stopStream();
            this.clearPreviewOnly();
        }
    }"
    x-on:stop-camera.window="stopStream()"
    x-on:pagehide.window="stopStream()"
    class="space-y-3"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <label for="{{ $inputId }}" class="block text-xs font-semibold text-nexora-text">{{ $label }}</label>
            @if ($hint)
                <p class="text-[11px] text-nexora-muted mt-0.5">{{ $hint }}</p>
            @endif
        </div>

        {{-- Switch Mode Pills --}}
        <div class="inline-flex rounded-xl border border-nexora-border bg-nexora-surface-alt p-0.5 text-xs">
            <button
                type="button"
                @click="setMode('camera')"
                :class="mode === 'camera' ? 'bg-nexora-surface text-nexora-primary font-semibold shadow-2xs' : 'text-nexora-muted hover:text-nexora-text'"
                class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 transition-all cursor-pointer"
            >
                <x-icon name="camera" class="w-3.5 h-3.5" />
                <span>Ambil Foto</span>
            </button>
            <button
                type="button"
                @click="setMode('upload')"
                :class="mode === 'upload' ? 'bg-nexora-surface text-nexora-primary font-semibold shadow-2xs' : 'text-nexora-muted hover:text-nexora-text'"
                class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 transition-all cursor-pointer"
            >
                <x-icon name="upload" class="w-3.5 h-3.5" />
                <span>Upload File</span>
            </button>
        </div>
    </div>

    {{-- Graceful Camera Fallback Notice --}}
    <div
        x-show="cameraError !== ''"
        x-cloak
        class="flex items-start gap-2 rounded-xl border border-[#F2DCB1] dark:border-[#5B4124] bg-[#FBF0DA]/80 dark:bg-[#382918]/70 px-3 py-2 text-xs text-[#8E5B1E] dark:text-[#F2C382]"
    >
        <x-icon name="info" class="w-4 h-4 shrink-0 mt-0.5" />
        <span x-text="cameraError"></span>
    </div>

    {{-- Mode 1: Live Camera --}}
    <div x-show="mode === 'camera'" x-cloak class="rounded-2xl border border-nexora-border bg-nexora-surface-alt/70 p-3 space-y-3">
        <div x-show="cameraLoading" class="py-10 text-center text-xs text-nexora-muted">
            Membuka kamera...
        </div>

        <div x-show="cameraActive" class="relative overflow-hidden rounded-xl border border-nexora-border bg-black">
            <video
                x-ref="video"
                autoplay
                playsinline
                muted
                :class="currentFacing === 'user' ? '-scale-x-100' : ''"
                class="w-full max-h-64 object-cover"
            ></video>
        </div>

        <div x-show="cameraActive" class="flex flex-wrap items-center justify-between gap-2">
            <button
                type="button"
                x-show="hasMultipleCameras"
                @click="switchCamera()"
                class="nx-btn-secondary py-1.5 px-3 text-xs"
            >
                <x-icon name="refresh-cw" class="w-3.5 h-3.5" />
                <span>Ganti Kamera</span>
            </button>

            <div class="flex items-center gap-2 ml-auto">
                <button type="button" @click="setMode('upload')" class="nx-btn-secondary py-1.5 px-3 text-xs">
                    Batal
                </button>
                <button type="button" @click="capturePhoto()" class="nx-btn-primary py-1.5 px-3.5 text-xs">
                    <x-icon name="camera" class="w-3.5 h-3.5" />
                    <span>Jepret Foto</span>
                </button>
            </div>
        </div>

        <div x-show="!cameraActive && !cameraLoading && previewUrl" class="text-center">
            <button type="button" @click="startCamera()" class="nx-btn-outline-primary py-1.5 px-3 text-xs">
                <x-icon name="camera" class="w-3.5 h-3.5" />
                <span>Ambil Ulang</span>
            </button>
        </div>
    </div>

    {{-- Mode 2: File Input (tetap ada di DOM agar multipart submit menerima hasil kamera via DataTransfer) --}}
    <div :class="mode === 'upload' ? '' : 'sr-only'">
        <input
            type="file"
            id="{{ $inputId }}"
            name="{{ $name }}"
            x-ref="fileInput"
            accept="image/*"
            @change="handleFileSelect($event)"
            class="block w-full text-xs text-nexora-muted rounded-xl border {{ $hasError ? 'border-[#9A3B48] dark:border-[#F09EA9]' : 'border-nexora-border' }} bg-nexora-surface p-1.5 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-nexora-tint file:text-nexora-primary hover:file:bg-nexora-primary hover:file:text-nexora-on-primary file:transition-colors file:cursor-pointer"
        >
    </div>

    {{-- Compression Status / Size --}}
    <div x-show="sizeInfo !== ''" x-cloak class="flex items-center justify-between gap-2 text-xs text-nexora-muted">
        <span x-text="sizeInfo"></span>
        <button
            type="button"
            x-show="previewUrl"
            @click="clearPhoto()"
            class="font-semibold text-[#9A3B48] dark:text-[#F09EA9] hover:underline cursor-pointer"
        >
            Hapus Pilihan
        </button>
    </div>

    {{-- Live Preview of Newly Captured / Selected Photo --}}
    <div
        x-show="previewUrl !== null"
        x-cloak
        class="rounded-xl border border-nexora-border bg-nexora-surface-alt p-2.5 inline-block"
    >
        <div class="text-[11px] text-nexora-muted mb-1">Preview foto siap kirim:</div>
        <img :src="previewUrl || ''" alt="Preview Foto" class="max-h-48 rounded-lg object-contain">
    </div>

    {{-- Existing Saved Photo on Edit --}}
    @if ($existingUrl)
        <div x-show="previewUrl === null" class="p-3 rounded-xl border border-nexora-border bg-nexora-surface-alt/60 inline-block space-y-2">
            <div class="text-xs text-nexora-muted">Foto saat ini:</div>
            <img src="{{ $existingUrl }}" alt="Foto Saat Ini" class="max-h-44 rounded-lg border border-nexora-border object-contain">
            @if ($removeName)
                <div>
                    <x-custom-checkbox :name="$removeName" label="Hapus foto saat ini" :danger="true" />
                </div>
            @endif
        </div>
    @endif
</div>
