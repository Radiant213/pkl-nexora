<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — Nexora PKL Diskominfo Banyumas</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-nexora.jpg') }}">

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('nexora-theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (!saved && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-nexora-bg text-nexora-text flex items-center justify-center p-4 relative overflow-x-hidden">
    {{-- Subtle Ambient Glow --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden">
        <div class="absolute -top-24 -left-24 w-80 h-80 rounded-full bg-nexora-primary/10 blur-3xl"></div>
        <div class="absolute -bottom-24 -right-24 w-96 h-96 rounded-full bg-nexora-primary/10 blur-3xl"></div>
    </div>

    {{-- Theme Toggle --}}
    <div class="fixed top-4 right-4 z-20">
        <button
            type="button"
            x-data="nexoraTheme()"
            @click="toggle()"
            :title="dark ? 'Aktifkan Light Mode' : 'Aktifkan Dark Mode'"
            aria-label="Ubah tema tampilan"
            class="inline-flex items-center justify-center w-10 h-10 rounded-xl border border-nexora-border bg-nexora-surface/90 backdrop-blur-xs text-nexora-muted hover:text-nexora-primary hover:bg-nexora-tint/60 shadow-xs transition-all cursor-pointer"
        >
            <x-icon x-show="!dark" name="moon" class="w-4.5 h-4.5" />
            <x-icon x-show="dark" x-cloak name="sun" class="w-4.5 h-4.5" />
        </button>
    </div>

    <div class="relative z-10 w-full max-w-md nx-card overflow-hidden">
        {{-- Brand Header --}}
        <div class="px-6 pt-8 pb-6 text-center border-b border-nexora-border bg-nexora-tint/45">
            <img
                src="{{ asset('images/logo-nexora.jpg') }}"
                alt="Logo Nexora"
                class="w-20 h-20 rounded-full object-cover ring-3 ring-nexora-primary/25 dark:ring-nexora-primary/40 shadow-sm mx-auto mb-3"
            >
            <div class="font-brand text-4xl font-bold lowercase tracking-wide text-nexora-primary leading-none">
                nexora
            </div>
            <h1 class="text-sm font-semibold text-nexora-text mt-2">Presensi &amp; Logbook PKL</h1>
            <p class="text-xs text-nexora-muted mt-0.5">{{ config('pkl.instansi') }}</p>
        </div>

        <div class="p-6 sm:p-7 space-y-5">
            @if (session('success'))
                <div class="flex items-start gap-2.5 rounded-xl border border-[#CFE3D6] dark:border-[#2C5340] bg-[#F4FAF6] dark:bg-[#192B22] px-3.5 py-2.5 text-xs font-medium text-[#2F684A] dark:text-[#8CD3AD]">
                    <x-icon name="check-circle" class="w-4 h-4 shrink-0 mt-0.5" />
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="flex items-start gap-2.5 rounded-xl border border-[#ECC9CE] dark:border-[#5D333C] bg-[#FFF5F6] dark:bg-[#2E1A1F] px-3.5 py-2.5 text-xs font-medium text-[#9A3B48] dark:text-[#F09EA9]">
                    <x-icon name="alert-circle" class="w-4 h-4 shrink-0 mt-0.5" />
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            {{-- Google OAuth --}}
            <a
                href="{{ route('auth.google') }}"
                class="w-full inline-flex items-center justify-center gap-2.5 rounded-xl border border-nexora-border bg-nexora-surface px-4 py-2.5 text-sm font-semibold text-nexora-text shadow-2xs hover:bg-nexora-tint/45 hover:border-nexora-primary/40 transition-all duration-150"
            >
                <svg class="w-4.5 h-4.5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
                    <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                    <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
                </svg>
                <span>Masuk dengan Google</span>
            </a>

            <div class="flex items-center gap-3">
                <div class="h-px flex-1 bg-nexora-border"></div>
                <span class="text-xs text-nexora-muted">atau masuk manual</span>
                <div class="h-px flex-1 bg-nexora-border"></div>
            </div>

            {{-- Manual Login Form --}}
            <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="login" class="block text-xs font-semibold text-nexora-text mb-1.5">Username atau Email</label>
                    <input
                        type="text"
                        id="login"
                        name="login"
                        value="{{ old('login') }}"
                        placeholder="Masukkan username atau email"
                        required
                        autofocus
                        class="nx-input @error('login') border-[#9A3B48] dark:border-[#F09EA9] @enderror"
                    >
                </div>

                <div x-data="{ showPassword: false }">
                    <label for="password" class="block text-xs font-semibold text-nexora-text mb-1.5">Password</label>
                    <div class="relative">
                        <input
                            :type="showPassword ? 'text' : 'password'"
                            id="password"
                            name="password"
                            placeholder="Masukkan password"
                            required
                            class="nx-input pr-10 @error('password') border-[#9A3B48] dark:border-[#F09EA9] @enderror"
                        >
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-lg p-1 text-nexora-muted hover:text-nexora-text transition-colors cursor-pointer"
                        >
                            <x-icon x-show="!showPassword" name="eye" class="w-4 h-4" />
                            <x-icon x-show="showPassword" x-cloak name="eye-off" class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <div class="pt-0.5">
                    <x-custom-checkbox name="remember" label="Ingat saya di perangkat ini" />
                </div>

                <button type="submit" class="w-full nx-btn-primary py-2.5">
                    <span>Masuk</span>
                </button>
            </form>

            <div class="pt-4 border-t border-nexora-border flex items-center justify-center gap-1.5 text-xs text-nexora-muted">
                <x-icon name="shield" class="w-3.5 h-3.5 text-nexora-primary shrink-0" />
                <span>Sistem internal khusus anggota PKL Diskominfo Banyumas.</span>
            </div>
        </div>
    </div>
</body>
</html>
