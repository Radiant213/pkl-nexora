<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Nexora PKL Diskominfo Banyumas</title>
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
    @stack('styles')
</head>
<body x-data="{ sidebarOpen: false }" class="min-h-screen bg-nexora-bg text-nexora-text">
    @php
        $authUser = auth()->user();
    @endphp

    {{-- Mobile Backdrop --}}
    <div
        x-show="sidebarOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="sidebarOpen = false"
        class="fixed inset-0 z-30 bg-[#161113]/50 backdrop-blur-xs lg:hidden"
    ></div>

    {{-- Sidebar --}}
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed inset-y-0 left-0 z-40 w-64 bg-nexora-surface border-r border-nexora-border flex flex-col transition-transform duration-200 ease-out"
    >
        {{-- Brand Header --}}
        <div class="px-5 py-4 border-b border-nexora-border flex items-center justify-between gap-2">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
                <img
                    src="{{ asset('images/logo-nexora.jpg') }}"
                    alt="Logo Nexora"
                    class="w-10 h-10 rounded-full object-cover ring-2 ring-nexora-primary/25 dark:ring-nexora-primary/35 shadow-xs shrink-0"
                >
                <div class="leading-tight">
                    <div class="font-brand text-2xl font-bold lowercase tracking-wide text-nexora-primary group-hover:text-nexora-primary-hover transition-colors">
                        nexora
                    </div>
                    <div class="text-[11px] font-medium text-nexora-muted">PKL Diskominfo</div>
                </div>
            </a>
            <button
                type="button"
                @click="sidebarOpen = false"
                aria-label="Tutup menu"
                class="lg:hidden rounded-xl p-1.5 text-nexora-muted hover:text-nexora-text hover:bg-nexora-tint/60 transition-colors cursor-pointer"
            >
                <x-icon name="x" class="w-5 h-5" />
            </button>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 overflow-y-auto px-3.5 py-4 space-y-1">
            @php
                $navItems = [
                    ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home'],
                    ['route' => 'presensi.index', 'match' => 'presensi.*', 'label' => 'Presensi', 'icon' => 'fingerprint'],
                    ['route' => 'logbooks.index', 'match' => 'logbooks.*', 'label' => 'Logbook', 'icon' => 'book-open'],
                    ['route' => 'notes.index', 'match' => 'notes.*', 'label' => 'Notes PKL', 'icon' => 'sticky-note'],
                    ['route' => 'kalender.index', 'match' => 'kalender.*', 'label' => 'Kalender', 'icon' => 'calendar'],
                    ['route' => 'profile.edit', 'match' => 'profile.*', 'label' => 'Profil', 'icon' => 'user-circle'],
                ];
            @endphp

            @foreach ($navItems as $nav)
                @php
                    $active = request()->routeIs($nav['match']);
                @endphp
                <a
                    href="{{ route($nav['route']) }}"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-all duration-150 {{ $active ? 'bg-nexora-tint text-nexora-primary font-semibold shadow-2xs' : 'text-nexora-muted font-medium hover:bg-nexora-surface-alt hover:text-nexora-text' }}"
                >
                    <x-icon :name="$nav['icon']" class="w-4.5 h-4.5 shrink-0" />
                    <span>{{ $nav['label'] }}</span>
                </a>
            @endforeach
        </nav>

        {{-- User Footer --}}
        <div class="p-3.5 border-t border-nexora-border bg-nexora-surface-alt/50">
            <div class="flex items-center gap-2.5 mb-3">
                <span class="w-9 h-9 rounded-full bg-nexora-tint text-nexora-primary font-bold text-xs flex items-center justify-center overflow-hidden ring-1 ring-nexora-border shrink-0">
                    @if ($authUser->avatar)
                        <img src="{{ $authUser->avatar }}" alt="{{ $authUser->name }}" referrerpolicy="no-referrer" class="w-full h-full object-cover">
                    @else
                        {{ $authUser->inisial() }}
                    @endif
                </span>
                <div class="min-w-0 flex-1 leading-tight">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs font-semibold text-nexora-text truncate">{{ $authUser->name }}</span>
                        @if ($authUser->isAdmin())
                            <span class="px-1.5 py-0.5 rounded-md bg-nexora-tint text-nexora-primary text-[10px] font-bold shrink-0">Admin</span>
                        @endif
                    </div>
                    <div class="text-[11px] text-nexora-muted truncate mt-0.5">{{ $authUser->bidangPenempatan()->nama_bidang }}</div>
                </div>
            </div>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full nx-btn-secondary py-2 text-xs">
                    <x-icon name="logout" class="w-3.5 h-3.5" />
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Wrapper --}}
    <div class="lg:pl-64 min-h-screen flex flex-col">
        {{-- Sticky Topbar --}}
        <header class="sticky top-0 z-20 bg-nexora-surface/85 backdrop-blur-md border-b border-nexora-border px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <button
                    type="button"
                    @click="sidebarOpen = true"
                    aria-label="Buka menu"
                    class="lg:hidden rounded-xl border border-nexora-border bg-nexora-surface p-2 text-nexora-text hover:bg-nexora-tint/60 transition-colors cursor-pointer"
                >
                    <x-icon name="menu" class="w-4.5 h-4.5" />
                </button>
                <h1 class="text-sm sm:text-base font-bold text-nexora-text truncate">@yield('page-title', 'Dashboard')</h1>
            </div>

            <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                <span class="hidden md:inline-flex items-center gap-1.5 text-xs text-nexora-muted">
                    <x-icon name="calendar" class="w-3.5 h-3.5 text-nexora-primary" />
                    <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                </span>

                {{-- Light/Dark Mode Toggle --}}
                <button
                    type="button"
                    x-data="nexoraTheme()"
                    @click="toggle()"
                    :title="dark ? 'Aktifkan Light Mode' : 'Aktifkan Dark Mode'"
                    aria-label="Ubah tema tampilan"
                    class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-nexora-border bg-nexora-surface text-nexora-muted hover:text-nexora-primary hover:bg-nexora-tint/60 transition-all duration-150 cursor-pointer"
                >
                    <x-icon x-show="!dark" name="moon" class="w-4 h-4" />
                    <x-icon x-show="dark" x-cloak name="sun" class="w-4 h-4" />
                </button>

                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 rounded-xl pl-1 pr-2.5 py-1 hover:bg-nexora-tint/50 transition-colors">
                    <span class="w-7.5 h-7.5 rounded-full bg-nexora-tint text-nexora-primary font-bold text-xs flex items-center justify-center overflow-hidden ring-1 ring-nexora-border shrink-0">
                        @if ($authUser->avatar)
                            <img src="{{ $authUser->avatar }}" alt="{{ $authUser->name }}" referrerpolicy="no-referrer" class="w-full h-full object-cover">
                        @else
                            {{ $authUser->inisial() }}
                        @endif
                    </span>
                    <span class="hidden sm:inline text-xs font-semibold text-nexora-text">{{ $authUser->name }}</span>
                </a>
            </div>
        </header>

        {{-- Floating Flash Toasts --}}
        <div class="fixed top-18 right-4 z-50 w-[calc(100%-2rem)] max-w-sm space-y-2 pointer-events-none">
            @if (session('success'))
                <x-toast type="success" :message="session('success')" />
            @endif
            @if (session('error'))
                <x-toast type="error" :message="session('error')" />
            @endif
        </div>

        {{-- Content --}}
        <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 py-6">
            @yield('content')
        </main>

        <footer class="border-t border-nexora-border bg-nexora-surface/60 py-3.5 px-4 text-center text-xs text-nexora-muted">
            &copy; {{ date('Y') }} <span class="font-brand text-sm font-semibold lowercase text-nexora-primary">nexora</span> · {{ config('pkl.instansi') }}
        </footer>
    </div>

    {{-- Shared Delete Confirmation Modal --}}
    <x-modal name="modal-confirm-delete" title="Konfirmasi Hapus" maxWidth="md">
        <div class="space-y-4">
            <p class="text-sm text-nexora-muted" x-text="payload.message || 'Yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.'"></p>

            <form :action="payload.action" method="POST" class="flex items-center justify-end gap-2.5 pt-2">
                @csrf
                @method('DELETE')
                <button type="button" @click="$dispatch('close-modal', 'modal-confirm-delete')" class="nx-btn-secondary py-2">
                    Batal
                </button>
                <button type="submit" class="nx-btn-danger-soft px-4 py-2 text-sm">
                    <x-icon name="trash" class="w-4 h-4" />
                    <span>Ya, Hapus</span>
                </button>
            </form>
        </div>
    </x-modal>

    <script src="{{ asset('js/image-compressor.js') }}"></script>
    @stack('scripts')
</body>
</html>
